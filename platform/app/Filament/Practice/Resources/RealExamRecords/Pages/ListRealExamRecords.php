<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\RealExamRecords\Pages;

use App\Filament\Practice\Resources\RealExamRecords\RealExamRecordResource;
use Filament\Resources\Pages\ListRecords;

class ListRealExamRecords extends ListRecords
{
    protected static string $resource = RealExamRecordResource::class;
}
