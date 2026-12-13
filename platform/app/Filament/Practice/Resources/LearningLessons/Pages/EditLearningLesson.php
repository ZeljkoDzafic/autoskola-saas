<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningLessons\Pages;

use App\Filament\Practice\Resources\LearningLessons\LearningLessonResource;
use App\Filament\Practice\Support\ContentActions;
use Filament\Resources\Pages\EditRecord;

class EditLearningLesson extends EditRecord
{
    protected static string $resource = LearningLessonResource::class;

    protected function getHeaderActions(): array
    {
        return ContentActions::make();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['blocks'] = array_values((array) ($data['blocks'] ?? []));
        $data['question_areas'] = array_values((array) ($data['question_areas'] ?? []));
        $data['prerequisite_ids'] = array_values((array) ($data['prerequisite_ids'] ?? []));

        return $data;
    }
}
