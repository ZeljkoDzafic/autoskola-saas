<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\PlatformPanelProvider;
use App\Providers\Filament\PracticePanelProvider;
use App\Support\Geo\GeoServiceProvider;

return [
    AppServiceProvider::class,
    PlatformPanelProvider::class,
    PracticePanelProvider::class,
    GeoServiceProvider::class,
];
