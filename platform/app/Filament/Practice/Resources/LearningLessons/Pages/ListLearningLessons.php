<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningLessons\Pages;

use App\Filament\Practice\Resources\LearningLessons\LearningLessonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningLessons extends ListRecords
{
    protected static string $resource = LearningLessonResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
