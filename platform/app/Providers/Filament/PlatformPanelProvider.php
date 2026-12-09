<?php

namespace App\Providers\Filament;

use App\Filament\Platform\Pages\PlatformOperations;
use App\Filament\Platform\Resources\Organizations\OrganizationResource;
use App\Filament\Platform\Resources\Users\UserResource;
use App\Filament\Shared\Pages\Profile;
use App\Support\Authorization\StaffMfa;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;

class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('platform')
            ->path('platform')
            ->assets([Css::make('platform-operations', asset('css/platform-operations.css'))])
            ->login()
            // Dvostepena prijava osoblja (kod na e-mail); obavezna kad je STAFF_MFA_REQUIRED ukljucen.
            ->multiFactorAuthentication(
                [EmailAuthentication::make()->codeExpiryMinutes(10)],
                isRequired: fn (): bool => StaffMfa::required(),
            )
            ->profile(Profile::class, isSimple: false)
            ->pages([Dashboard::class, PlatformOperations::class])
            ->middleware([
                'web',
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class], isPersistent: true)
            ->resources([
                OrganizationResource::class,
                UserResource::class,
            ]);
    }
}
