<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\BookingSettings\Pages;

use App\Filament\Practice\Resources\BookingSettings\BookingSettingResource;
use Filament\Resources\Pages\ListRecords;

class ListBookingSettings extends ListRecords
{
    protected static string $resource = BookingSettingResource::class;
}
