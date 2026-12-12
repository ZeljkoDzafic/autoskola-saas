<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\DrivingSessions\Pages;

use App\Filament\Practice\Resources\DrivingSessions\DrivingSessionResource;
use Filament\Resources\Pages\ListRecords;

class ListDrivingSessions extends ListRecords
{
    protected static string $resource = DrivingSessionResource::class;
}
