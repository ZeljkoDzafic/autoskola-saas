<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\StudentDeadlines\Pages;

use App\Filament\Practice\Resources\StudentDeadlines\StudentDeadlineResource;
use Filament\Resources\Pages\ListRecords;

class ListStudentDeadlines extends ListRecords
{
    protected static string $resource = StudentDeadlineResource::class;
}
