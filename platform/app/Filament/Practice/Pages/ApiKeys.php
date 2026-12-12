<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Integration\ApiKeyService;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\ApiKey;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * API pristup skole (B4): izdavanje, rotacija i opoziv kljuceva. Samo vlasnik/administrator (rola owner ili admin) i samo ako plan ima
 * funkciju api_access. Tajna se prikazuje JEDNOM, odmah poslije izdavanja/rotacije; u bazi je samo SHA-256.
 */
final class ApiKeys extends Page
{
    protected string $view = 'filament.practice.api-keys';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected static ?string $slug = 'api-pristup';

    public ?string $revealedSecret = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        $organizationId = app(TenantContext::class)->id();

        return $user instanceof User && $organizationId !== null
            && $user->organizationMemberships()->where('organization_id', $organizationId)->whereIn('role', ['owner', 'admin'])
                ->where('active_from', '<=', today())->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', today()))->exists();
    }

    public static function getNavigationLabel(): string
    {
        return __('apikeys.title');
    }

    public function getTitle(): string
    {
        return __('apikeys.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label(__('apikeys.create'))
                ->visible(fn (): bool => $this->planAllows())
                ->schema([
                    TextInput::make('name')->label(__('apikeys.name'))->required()->maxLength(80),
                    CheckboxList::make('scopes')->label(__('apikeys.scopes'))->options(collect(ApiKeyService::SCOPES)->mapWithKeys(fn (string $s): array => [$s => $s])->all())
                        ->default(ApiKeyService::DEFAULT_SCOPES)->required(),
                    Select::make('lifetime')->label(__('apikeys.lifetime'))->options([30 => '30', 90 => '90', 180 => '180', 365 => '365'])->default(ApiKeyService::DEFAULT_LIFETIME_DAYS)->required(),
                ])
                ->action(function (array $data): void {
                    $name = is_string($data['name'] ?? null) ? $data['name'] : '';
                    $days = is_numeric($data['lifetime'] ?? null) ? (int) $data['lifetime'] : ApiKeyService::DEFAULT_LIFETIME_DAYS;
                    $this->revealedSecret = app(ApiKeyService::class)->issue($name, array_values(array_filter((array) ($data['scopes'] ?? []), 'is_string')), $this->actor(), $days)['secret'];
                }),
        ];
    }

    public function rotate(string $id): void
    {
        $actor = $this->actor();
        $this->revealedSecret = app(ApiKeyService::class)->rotate($this->keyOf($id), $actor)['secret'];
    }

    public function revoke(string $id): void
    {
        $actor = $this->actor();
        app(ApiKeyService::class)->revoke($this->keyOf($id), $actor);
        Notification::make()->title(__('apikeys.revoked'))->success()->send();
    }

    public function dismissSecret(): void
    {
        $this->revealedSecret = null;
    }

    private function planAllows(): bool
    {
        $organizationId = app(TenantContext::class)->id();

        return $organizationId !== null && app(EntitlementService::class)->hasFeature($organizationId, 'api_access');
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && self::canAccess() && $this->planAllows(), 403);

        return $user;
    }

    private function keyOf(string $id): ApiKey
    {
        return ApiKey::query()->where('organization_id', app(TenantContext::class)->id())->findOrFail($id);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['keys' => ApiKey::query()->where('organization_id', app(TenantContext::class)->id())->orderByDesc('created_at')->get(), 'allowed' => $this->planAllows(), 'docsUrl' => route('public.api-docs')];
    }
}
