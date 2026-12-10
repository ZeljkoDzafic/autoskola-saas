<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\RegisterEntries\Pages;

use App\Filament\Practice\Resources\RegisterEntries\RegisterEntryResource;
use Filament\Resources\Pages\ListRecords;

class ListRegisterEntries extends ListRecords
{
    protected static string $resource = RegisterEntryResource::class;
}
