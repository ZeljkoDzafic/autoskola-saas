<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\TheoryClasses\Pages;

use App\Filament\Practice\Resources\TheoryClasses\TheoryClassResource;
use Filament\Resources\Pages\ListRecords;

final class ListTheoryClasses extends ListRecords
{
    protected static string $resource = TheoryClassResource::class;
}
