<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningCourses\Pages;

use App\Filament\Practice\Resources\LearningCourses\LearningCourseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningCourses extends ListRecords
{
    protected static string $resource = LearningCourseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
