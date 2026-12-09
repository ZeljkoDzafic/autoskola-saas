<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Locations\Pages;

use App\Filament\Practice\Resources\Locations\LocationResource;
use Filament\Resources\Pages\ListRecords;

class ListLocations extends ListRecords
{
    protected static string $resource = LocationResource::class;
}
