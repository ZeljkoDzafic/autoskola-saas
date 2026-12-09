<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LessonRequests\Pages;

use App\Filament\Practice\Resources\LessonRequests\LessonRequestResource;
use Filament\Resources\Pages\ListRecords;

final class ListLessonRequests extends ListRecords
{
    protected static string $resource = LessonRequestResource::class;
}
