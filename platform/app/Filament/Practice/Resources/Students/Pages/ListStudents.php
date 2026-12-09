<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Students\Pages;

use App\Filament\Practice\Resources\Students\StudentResource;
use Filament\Resources\Pages\ListRecords;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;
}
