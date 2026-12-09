<?php

namespace App\Providers\Filament;

use App\Filament\Platform\Pages\PlatformOperations;
use App\Filament\Platform\Resources\Organizations\OrganizationResource;
use App\Filament\Platform\Resources\Users\UserResource;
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
            ->profile()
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
