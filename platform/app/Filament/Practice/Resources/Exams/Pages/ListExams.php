<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Exams\Pages;

use App\Filament\Practice\Resources\Exams\ExamResource;
use Filament\Resources\Pages\ListRecords;

class ListExams extends ListRecords
{
    protected static string $resource = ExamResource::class;
}
