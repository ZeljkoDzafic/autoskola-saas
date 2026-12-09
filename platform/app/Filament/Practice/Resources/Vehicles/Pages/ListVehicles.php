<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Vehicles\Pages;

use App\Filament\Practice\Resources\Vehicles\VehicleResource;
use Filament\Resources\Pages\ListRecords;

class ListVehicles extends ListRecords
{
    protected static string $resource = VehicleResource::class;
}
