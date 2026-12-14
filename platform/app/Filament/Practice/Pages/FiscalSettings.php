<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\Exceptions\UnsupportedFiscalJurisdictionException;
use App\Domain\Billing\Fiscalization\FiscalJurisdictionResolver;
use App\Domain\Billing\Fiscalization\Ofs\FiscalRouting;
use App\Domain\Billing\Fiscalization\Ofs\FiscalSettingsService;
use App\Enums\FiscalJurisdiction;
use App\Filament\Practice\Support\FiscalInvoiceState;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\FiscalOutbox;
use App\Models\FiscalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Support\Fiscal\Exceptions\FiscalConfigurationException;
use App\Support\Fiscal\FiscalOperatingMode;
use App\Support\Fiscal\FiscalTransport;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Fiskalizacija (OFS, Republika Srpska): postavke, test veze (bez izdavanja racuna) i stanje
 * uredjaja/reda. Samo vlasnik. API kljuc se NE prikazuje nikad (samo "postavljen"); PIN
 * bezbjednosnog elementa se NE unosi ovdje nego na uredjaju.
 */
class FiscalSettings extends Page
{
    protected string $view = 'filament.practice.pages.fiscal-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected static ?string $slug = 'fiskalizacija';

    public static function getNavigationLabel(): string
    {
        return __('fiscal.nav');
    }

    public function getTitle(): string
    {
        return __('fiscal.nav');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        $organizationId = app(TenantContext::class)->id();

        if (! $user instanceof User || $organizationId === null) {
            return false;
        }

        $isOwner = $user->organizationMemberships()->where('organization_id', $organizationId)
            ->whereIn('role', ['owner', 'admin'])->where('active_from', '<=', today())
            ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>=', today()))->exists();

        if (! $isOwner) {
            return false;
        }

        // Samo skola u Republici Srpskoj (jurisdikcija `ba-srp`; BiH bez izbora entiteta i FBiH nemaju integraciju).
        $organization = Organization::query()->find($organizationId);

        try {
            return $organization instanceof Organization && (new FiscalJurisdictionResolver)->resolve($organization) === FiscalJurisdiction::BosniaSrpska;
        } catch (UnsupportedFiscalJurisdictionException) {
            return false;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label(__('fiscal.edit'))
                ->icon('heroicon-o-cog-6-tooth')
                ->fillForm(function (): array {
                    $s = $this->setting();

                    return [
                        'mode' => $s?->mode->value ?? FiscalOperatingMode::Off->value,
                        'transport' => $s?->transport->value ?? FiscalTransport::Local->value,
                        'base_url' => $s?->base_url,
                        'device_serial' => $s?->device_serial,
                        'cashier' => $s?->cashier,
                        'default_tax_label' => $s?->default_tax_label,
                        'receipt_layout' => $s?->receipt_layout ?? 'Slip',
                        'training_mode' => $s?->training_mode ?? false,
                    ];
                })
                ->schema([
                    Select::make('mode')
                        ->label(__('fiscal.mode'))
                        ->helperText(__('fiscal.mode_help'))
                        ->options([
                            'off' => __('fiscal.mode_off'),
                            'optional' => __('fiscal.mode_optional'),
                            'required' => __('fiscal.mode_required'),
                        ])
                        ->required(),
                    Select::make('transport')
                        ->label(__('fiscal.transport'))
                        ->options([
                            'local' => __('fiscal.transport_local'),
                            'cloud' => __('fiscal.transport_cloud'),
                        ])
                        ->required(),
                    TextInput::make('base_url')
                        ->label(__('fiscal.base_url'))
                        ->helperText(__('fiscal.base_url_help'))
                        ->url()
                        ->maxLength(200),
                    TextInput::make('api_key')
                        ->label(__('fiscal.api_key'))
                        ->helperText(__('fiscal.api_key_help'))
                        ->password()
                        ->autocomplete(false)
                        ->maxLength(200),
                    TextInput::make('device_serial')
                        ->label(__('fiscal.serial'))
                        ->maxLength(80),
                    TextInput::make('cashier')
                        ->label(__('fiscal.cashier'))
                        ->maxLength(50),
                    Select::make('default_tax_label')
                        ->label(__('fiscal.default_tax_label'))
                        ->helperText(__('fiscal.default_tax_label_help'))
                        ->options(fn (): array => $this->taxLabelOptions())
                        ->placeholder('—'),
                    Select::make('receipt_layout')
                        ->label(__('fiscal.layout'))
                        ->options(['Slip' => __('fiscal.layout_slip'), 'Invoice' => __('fiscal.layout_a4')])
                        ->required(),
                    Toggle::make('training_mode')
                        ->label(__('fiscal.training'))
                        ->helperText(__('fiscal.training_help'))
                        ->visible(fn (): bool => FiscalRouting::trainingAllowed()),
                ])
                ->action(function (array $data): void {
                    $user = $this->owner();
                    // Slika racuna: Slip -> PNG, A4 (Invoice) -> PDF (OFS receiptImageFormat).
                    $data['image_format'] = ($data['receipt_layout'] ?? 'Slip') === 'Invoice' ? 'Pdf' : 'Png';

                    try {
                        app(FiscalSettingsService::class)->save($this->organizationId(), $data, $user);
                    } catch (FiscalConfigurationException $e) {
                        Notification::make()->title(__('fiscal.invalid'))->body($e->getMessage())->danger()->send();

                        throw new Halt;
                    }

                    Notification::make()->title(__('fiscal.saved'))->success()->send();
                }),
            Action::make('test')
                ->label(__('fiscal.test'))
                ->icon('heroicon-o-signal')
                ->color('gray')
                ->visible(fn (): bool => $this->setting() instanceof FiscalSetting)
                ->action(function (): void {
                    $user = $this->owner();

                    try {
                        $status = app(FiscalSettingsService::class)->testConnection($this->organizationId(), $user);
                    } catch (FiscalConfigurationException) {
                        Notification::make()->title(__('fiscal.test_blocked'))->warning()->send();

                        return;
                    }

                    $status->isReady()
                        ? Notification::make()->title(__('fiscal.test_ok'))->success()->send()
                        : Notification::make()->title(__('fiscal.test_failed'))->body(FiscalInvoiceState::reasonLabel($status->problem))->warning()->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $setting = $this->setting();
        $organizationId = $this->organizationId();

        return [
            'setting' => $setting,
            'platformEnabled' => FiscalRouting::globallyEnabled(),
            'state' => $setting?->device_state,
            'summary' => app(FiscalSettingsService::class)->queueSummary($organizationId),
            'recent' => FiscalOutbox::query()->where('organization_id', $organizationId)->orderByDesc('created_at')->limit(10)->get(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function taxLabelOptions(): array
    {
        $setting = $this->setting();
        $labels = is_array($setting?->device_state['tax_labels'] ?? null) ? array_keys($setting->device_state['tax_labels']) : [];

        if ($setting?->default_tax_label !== null) {
            $labels[] = $setting->default_tax_label;
        }

        $options = [];
        foreach (array_unique(array_map('strval', $labels)) as $label) {
            $options[$label] = $label;
        }

        return $options;
    }

    private function setting(): ?FiscalSetting
    {
        return app(FiscalSettingsService::class)->current($this->organizationId());
    }

    private function organizationId(): string
    {
        $org = app(TenantContext::class)->id();
        abort_unless($org !== null, 403);

        return $org;
    }

    private function owner(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && self::canAccess(), 403);

        return $user;
    }
}
