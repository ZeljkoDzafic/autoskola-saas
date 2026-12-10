<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/** Javni profil skole za imenik (opis, grad, kontakt, radno vrijeme). Samo vlasnik/administrator; bez licnih podataka polaznika. */
final class SchoolProfile extends Page
{
    protected static ?string $slug = 'profil-skole';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.school-profile';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->id();

        return $user instanceof User && $organizationId !== null
            && $user->organizationMemberships()->where('organization_id', $organizationId)->whereIn('role', ['owner', 'admin'])
                ->where('active_from', '<=', today())->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', today()))->exists();
    }

    public static function getNavigationLabel(): string
    {
        return __('hybrid.profile.title');
    }

    public function getTitle(): string
    {
        return __('hybrid.profile.title');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        return ['school' => DB::table('organizations')->where('id', app(TenantContext::class)->id())->first()];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')->modalDescription(__('hybrid.profile.help'))
                ->fillForm(fn (): array => (array) DB::table('organizations')->where('id', app(TenantContext::class)->id())->first(['city', 'description', 'contact_phone', 'contact_email', 'opening_hours']))
                ->schema([
                    TextInput::make('city')->label(__('directory.city'))->maxLength(80),
                    Textarea::make('description')->label(__('hybrid.about'))->maxLength(2000),
                    TextInput::make('contact_phone')->label(__('hybrid.phone'))->tel()->maxLength(40),
                    TextInput::make('contact_email')->label(__('hybrid.email'))->email()->maxLength(254),
                    TextInput::make('opening_hours')->label(__('hybrid.hours'))->maxLength(300),
                ])
                ->action(function (array $data): void {
                    abort_unless(self::canAccess(), 403);
                    $organizationId = app(TenantContext::class)->id();
                    $clean = [];
                    foreach (['city', 'description', 'contact_phone', 'contact_email', 'opening_hours'] as $key) {
                        $value = is_string($data[$key] ?? null) ? trim($data[$key]) : '';
                        $clean[$key] = $value === '' ? null : $value;
                    }
                    DB::table('organizations')->where('id', $organizationId)->update($clean);
                    DB::table('access_audit_logs')->insert([
                        'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId, 'action' => 'school.profile_updated',
                        'resource_type' => 'organization', 'resource_id' => $organizationId,
                    ]);
                    Notification::make()->success()->title(__('hybrid.profile.saved'))->send();
                }),
        ];
    }
}
