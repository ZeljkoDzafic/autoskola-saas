<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Invoices;

use App\Domain\Billing\Fiscalization\FiscalizationSettings;
use App\Domain\Billing\Fiscalization\Ofs\FiscalOutboxService;
use App\Domain\Billing\Fiscalization\Ofs\FiscalRouting;
use App\Domain\Billing\FiscalizationAdapter;
use App\Domain\Billing\Installments\InstallmentPlanService;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Filament\Practice\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Practice\Resources\Payments\PaymentResource;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\PriceItem;
use App\Models\Student;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;
use UnitEnum;

class InvoiceResource extends PracticeResource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.invoice.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.invoice.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.invoice.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('student_id', Student::class, 'full_name')->required(),
            Select::make('price_item_id')->label(__('practice.fields.price_item'))->dehydrated(false)->live()->searchable()
                ->options(fn (): array => PriceItem::query()
                    ->where('organization_id', app(TenantContext::class)->id())
                    ->where('active', true)->orderBy('name')->pluck('name', 'id')->all())
                ->afterStateUpdated(static function (mixed $state, Set $set): void {
                    $item = is_string($state)
                        ? PriceItem::query()->where('organization_id', app(TenantContext::class)->id())->find($state)
                        : null;

                    if ($item instanceof PriceItem) {
                        $set('amount', $item->amount);
                        $set('currency', $item->currency);
                        $set('description', $item->name);
                    }
                }),
            TextInput::make('invoice_number')->label(__('practice.fields.invoice_number'))->required()->maxLength(80),
            static::choice('invoice_status', InvoiceStatus::cases(), 'practice.status')->required()->default('draft'),
            TextInput::make('amount')->label(__('practice.fields.amount'))->required()->numeric()->minValue(0)->maxValue(9999999999.99)->step('0.01'),
            static::choice('currency', ['BAM', 'EUR', 'RSD', 'MKD'])->required(),
            DatePicker::make('issued_on')->label(__('practice.fields.issued_on'))->required()->default(today()),
            DatePicker::make('due_on')->label(__('practice.fields.due_on'))->afterOrEqual('issued_on'),
            Textarea::make('description')->label(__('practice.fields.description'))->maxLength(4000)->columnSpanFull(),
            Textarea::make('notes')->label(__('practice.fields.notes'))->maxLength(4000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withSum([
                'payments as confirmed_amount' => fn (Builder $payments): Builder => $payments
                    ->where('organization_id', app(TenantContext::class)->id())
                    ->where('payment_status', PaymentStatus::Paid->value),
            ], 'amount'))
            ->recordActions([
                EditAction::make()->button()->using(static function (Invoice $record, array $data, EditAction $action): void {
                    $invoice = Invoice::query()
                        ->where('organization_id', app(TenantContext::class)->id())
                        ->lockForUpdate()->findOrFail($record->getKey());

                    if ($invoice->currency !== null && $invoice->currency !== $data['currency']
                        && $invoice->payments()->where('organization_id', $invoice->organization_id)->exists()) {
                        Notification::make()->danger()->title(__('billing.currency_locked'))->send();
                        $action->halt();
                    }

                    $invoice->update($data);
                }),
                Action::make('fiscalize')->label(__('billing.fiscalize'))->icon(Heroicon::OutlinedReceiptPercent)
                    ->visible(fn (Invoice $record): bool => (FiscalizationSettings::anyEnabled() || app(FiscalRouting::class)->settingFor($record) !== null)
                        && $record->invoice_status === InvoiceStatus::Paid && $record->fiscalized_at === null)
                    ->authorize('update')
                    ->requiresConfirmation()->modalDescription(__('billing.fiscalize_confirm'))
                    ->action(static function (Invoice $record): void {
                        // Skola u Republici Srpskoj sa aktivnim OFS postavkama: zahtjev ide u outbox (ponovni pokusaj je idempotentan); inace stari fail-closed tok.
                        $ofs = app(FiscalRouting::class)->settingFor($record);

                        if ($ofs !== null) {
                            $outbox = app(FiscalOutboxService::class);
                            $outbox->dispatch($outbox->enqueueSale($record, $ofs));
                            Notification::make()->success()->title(__('fiscal.queued'))->send();

                            return;
                        }

                        try {
                            app(FiscalizationAdapter::class)->issueFiscalReceipt($record);
                        } catch (Throwable $exception) {
                            // Poruke izuzetaka fiskalnog sloja ne nose iznos, tijelo zahtjeva ni kredencijale.
                            Log::warning('Fiscalization failed: '.$exception->getMessage(), ['invoice_id' => $record->getKey()]);
                            Notification::make()->danger()->title(__('billing.fiscalization_failed'))->send();

                            return;
                        }

                        app(AuditLogger::class)->record(new AuditEvent(
                            action: 'invoice.fiscalized',
                            resourceType: 'invoices',
                            resourceId: $record->id,
                            actorUserId: is_string(auth()->id()) ? (string) auth()->id() : null,
                            actingOrganizationId: $record->organization_id,
                        ));
                        Notification::make()->success()->title(__('billing.fiscalized'))->send();
                    }),
                Action::make('installments')->label(__('billing.installments.create'))->icon(Heroicon::OutlinedCalendarDays)
                    ->visible(fn (Invoice $record): bool => in_array($record->invoice_status, [InvoiceStatus::Draft, InvoiceStatus::Issued, InvoiceStatus::Overdue], true)
                        && bccomp(InstallmentPlanService::money($record->amount), '0', 2) > 0
                        && ! InvoiceInstallment::query()->where('organization_id', $record->organization_id)->where('invoice_id', $record->id)->exists())
                    ->authorize('update')
                    ->schema([
                        TextInput::make('count')->label(__('billing.installments.count'))->numeric()->integer()->required()->minValue(2)->maxValue(InstallmentPlanService::MAX_INSTALLMENTS)->default(3),
                        DatePicker::make('first_due')->label(__('billing.installments.first_due'))->required()->default(today()->addMonth()),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            app(InstallmentPlanService::class)->create($record, is_numeric($data['count'] ?? null) ? (int) $data['count'] : 0, CarbonImmutable::parse(is_string($data['first_due'] ?? null) ? $data['first_due'] : 'today'));
                        } catch (InvalidArgumentException) {
                            Notification::make()->danger()->title(__('billing.installments.failed'))->send();

                            return;
                        }

                        Notification::make()->success()->title(__('billing.installments.created'))->send();
                    }),
                Action::make('payments')->label(__('billing.payments'))->icon(Heroicon::OutlinedBanknotes)
                    ->url(fn (Invoice $record): string => PaymentResource::getUrl('index', [
                        'tableFilters' => ['invoice_id' => ['value' => $record->getKey()]],
                    ])),
            ], position: RecordActionsPosition::BeforeColumns)
            ->columns([
                TextColumn::make('invoice_number')->label(__('practice.fields.invoice_number'))->weight('semibold')->description(fn (Invoice $record): ?string => $record->description),
                TextColumn::make('student.full_name')->label(__('practice.fields.student_id')),
                TextColumn::make('invoice_status')->label(__('practice.fields.invoice_status'))->badge()
                    ->color(fn (InvoiceStatus $state): string => match ($state) {
                        InvoiceStatus::Paid => 'success',
                        InvoiceStatus::Overdue => 'danger',
                        InvoiceStatus::Issued => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (InvoiceStatus $state): string => __('practice.status.'.$state->value)),
                TextColumn::make('amount')->label(__('practice.fields.amount'))->formatStateUsing(
                    fn (string $state, Invoice $record): string => trim($state.' '.$record->currency),
                ),
                TextColumn::make('confirmed_amount')->label(__('billing.confirmed'))
                    ->state(fn (Invoice $record): string => trim(bcadd((string) ($record->confirmed_amount ?? '0'), '0', 2).' '.$record->currency)),
                TextColumn::make('balance')->label(__('billing.balance'))->weight('semibold')
                    ->state(fn (Invoice $record): string => trim(bcsub((string) $record->amount, (string) ($record->confirmed_amount ?? '0'), 2).' '.$record->currency)),
                TextColumn::make('installment_summary')->label(__('billing.installments.title'))->placeholder('-')
                    ->state(static function (Invoice $record): ?string {
                        $rows = app(InstallmentPlanService::class)->status($record);

                        if ($rows === []) {
                            return null;
                        }

                        $paid = count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'paid'));
                        $overdue = count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'overdue'));

                        return $paid.'/'.count($rows).($overdue > 0 ? ' · '.__('billing.installments.overdue', ['count' => $overdue]) : '');
                    }),
                TextColumn::make('fiscal_receipt_number')->label(__('billing.fiscal_receipt_number'))->placeholder('-'),
                TextColumn::make('due_on')->label(__('practice.fields.due_on'))->date('d.m.Y.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
        ];
    }
}
