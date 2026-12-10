<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Payments;

use App\Domain\Payments\PaymentRejected;
use App\Domain\Payments\RefundFailedException;
use App\Domain\Payments\RefundService;
use App\Enums\PaymentStatus;
use App\Filament\Practice\Resources\Payments\Pages\ListPayments;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Filament\Shared\Support\StatusTone;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class PaymentResource extends PracticeResource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    public static function getModelLabel(): string
    {
        return __('billing.payment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing.payments');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            self::tenantSelect('invoice_id', Invoice::class, 'invoice_number')
                ->label(__('practice.fields.invoice_number'))->searchable(false)->required()->disabledOn('edit'),
            self::choice('payment_status', PaymentStatus::cases(), 'billing.status')
                ->label(__('practice.fields.status'))->required()->default(PaymentStatus::Paid->value),
            TextInput::make('amount')->label(__('practice.fields.amount'))
                ->required()->numeric()->minValue(0.01)->maxValue(9999999999.99)->rule('decimal:0,2')->step('0.01'),
            DateTimePicker::make('paid_on')->label(__('billing.payment_date'))->required()->seconds(false)->default(now()),
            TextInput::make('reference')->label(__('billing.reference'))->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)
            ->headerActions([
                CreateAction::make()->using(static function (array $data, CreateAction $action): Payment {
                    $organizationId = app(TenantContext::class)->id();
                    $invoice = Invoice::query()->where('organization_id', $organizationId)
                        ->lockForUpdate()->findOrFail($data['invoice_id']);

                    if ($invoice->currency === null) {
                        Notification::make()->danger()->title(__('billing.currency_required'))->send();
                        $action->halt();
                    }

                    return Payment::create($data + ['organization_id' => $organizationId]);
                }),
            ])
            ->recordActions([
                EditAction::make()->button(),
                Action::make('refund')->label(__('payonline.refund.action'))->color('gray')->requiresConfirmation()->modalDescription(__('payonline.refund.confirm'))
                    ->visible(fn (Payment $record): bool => Gate::allows('update', $record) && app(RefundService::class)->canRefund($record))
                    ->schema([TextInput::make('reason')->label(__('payonline.refund.reason'))->maxLength(200)])
                    ->action(function (Payment $record, array $data): void {
                        try {
                            $actor = auth()->user();
                            abort_unless($actor instanceof User, 403);
                            app(RefundService::class)->refund($record, $actor, is_string($data['reason'] ?? null) ? $data['reason'] : null);
                            Notification::make()->success()->title(__('payonline.refund.done'))->send();
                        } catch (RefundFailedException $e) {
                            Notification::make()->danger()->title(__('payonline.refund.failed.'.$e->reason))->send();
                        } catch (PaymentRejected $e) {
                            Notification::make()->danger()->title(__('payonline.refund.rejected.'.$e->reason))->send();
                        }
                    }),
            ], position: RecordActionsPosition::BeforeColumns)
            ->columns([
                TextColumn::make('invoice.invoice_number')->label(__('practice.fields.invoice_number'))->weight('semibold'),
                TextColumn::make('invoice.student.full_name')->label(__('practice.fields.student_id')),
                TextColumn::make('amount')->label(__('practice.fields.amount'))
                    ->formatStateUsing(fn (string $state, Payment $record): string => trim($state.' '.$record->invoice->currency)),
                TextColumn::make('payment_status')->label(__('practice.fields.status'))->badge()->color(fn (mixed $state): string => StatusTone::color($state))
                    ->formatStateUsing(fn (PaymentStatus $state): string => __('billing.status.'.$state->value)),
                TextColumn::make('paid_on')->label(__('billing.payment_date'))->dateTime('d.m.Y. H:i')->sortable(),
                TextColumn::make('reference')->label(__('billing.reference')),
            ])
            ->filters([
                SelectFilter::make('invoice_id')->label(__('practice.fields.invoice_number'))->options(
                    fn (): array => Invoice::query()->where('organization_id', app(TenantContext::class)->id())
                        ->orderBy('invoice_number')->pluck('invoice_number', 'id')->all(),
                ),
            ])
            ->defaultSort('paid_on', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListPayments::route('/')];
    }
}
