<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningLessons\Pages;

use App\Filament\Practice\Resources\LearningLessons\LearningLessonResource;
use App\Models\LearningLesson;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateLearningLesson extends CreateRecord
{
    protected static string $resource = LearningLessonResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $organizationId = app(TenantContext::class)->id();
        $base = Str::limit(Str::slug(Cast::str($data['title'] ?? 'tema')), 70, '');
        $slug = $base;
        for ($n = 2; LearningLesson::query()->where('organization_id', $organizationId)->where('course_id', $data['course_id'] ?? null)->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }
        $data['blocks'] = array_values((array) ($data['blocks'] ?? []));
        $data['question_areas'] = array_values((array) ($data['question_areas'] ?? []));

        return $data + ['organization_id' => $organizationId, 'slug' => $slug, 'status' => 'draft', 'created_by' => auth()->id()];
    }
}
