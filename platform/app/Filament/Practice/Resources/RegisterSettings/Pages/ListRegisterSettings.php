<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\RegisterSettings\Pages;

use App\Filament\Practice\Resources\RegisterSettings\RegisterSettingResource;
use Filament\Resources\Pages\ListRecords;

class ListRegisterSettings extends ListRecords
{
    protected static string $resource = RegisterSettingResource::class;
}
