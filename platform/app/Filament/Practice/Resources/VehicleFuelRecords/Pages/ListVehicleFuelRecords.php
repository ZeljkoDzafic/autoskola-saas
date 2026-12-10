<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\VehicleFuelRecords\Pages;

use App\Filament\Practice\Resources\VehicleFuelRecords\VehicleFuelRecordResource;
use Filament\Resources\Pages\ListRecords;

class ListVehicleFuelRecords extends ListRecords
{
    protected static string $resource = VehicleFuelRecordResource::class;
}
