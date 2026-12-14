<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\PlatformPanelProvider;
use App\Providers\Filament\PracticePanelProvider;
use App\Support\MailRotation\MailRotationServiceProvider;

return [
    AppServiceProvider::class,
    PlatformPanelProvider::class,
    PracticePanelProvider::class,
    MailRotationServiceProvider::class,
];
