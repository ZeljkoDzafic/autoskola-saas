<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningCourses\Pages;

use App\Filament\Practice\Resources\LearningCourses\LearningCourseResource;
use App\Filament\Practice\Support\ContentActions;
use Filament\Resources\Pages\EditRecord;

class EditLearningCourse extends EditRecord
{
    protected static string $resource = LearningCourseResource::class;

    protected function getHeaderActions(): array
    {
        return ContentActions::make();
    }
}
