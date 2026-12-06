<?php

declare(strict_types=1);

namespace App\Filament\Practice\Support;

enum PracticeNavigationGroup: string
{
    case Schedule = 'schedule';
    case Students = 'students';
    case Fleet = 'fleet';
    case Billing = 'billing';
}
