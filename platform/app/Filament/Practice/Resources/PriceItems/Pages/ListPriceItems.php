<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\PriceItems\Pages;

use App\Filament\Practice\Resources\PriceItems\PriceItemResource;
use Filament\Resources\Pages\ListRecords;

class ListPriceItems extends ListRecords
{
    protected static string $resource = PriceItemResource::class;
}
