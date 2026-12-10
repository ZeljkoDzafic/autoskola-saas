<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\VehicleServiceRecords\Pages;

use App\Filament\Practice\Resources\VehicleServiceRecords\VehicleServiceRecordResource;
use Filament\Resources\Pages\ListRecords;

class ListVehicleServiceRecords extends ListRecords
{
    protected static string $resource = VehicleServiceRecordResource::class;
}
