<?php

namespace App\Providers\Filament;

use App\Filament\Platform\Resources\Organizations\OrganizationResource;
use App\Filament\Platform\Resources\Users\UserResource;
use Filament\Panel;
use Filament\PanelProvider;

class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('platform')
            ->path('platform')
            ->login()
            ->registration()
            ->profile()
            ->resources([
                OrganizationResource::class,
                UserResource::class,
            ]);
    }
}
