<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Instructors\Pages;

use App\Filament\Practice\Resources\Instructors\InstructorResource;
use Filament\Resources\Pages\ListRecords;

class ListInstructors extends ListRecords
{
    protected static string $resource = InstructorResource::class;
}
