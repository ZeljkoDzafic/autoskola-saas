<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningCourses\Pages;

use App\Filament\Practice\Resources\LearningCourses\LearningCourseResource;
use App\Models\LearningCourse;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateLearningCourse extends CreateRecord
{
    protected static string $resource = LearningCourseResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $organizationId = app(TenantContext::class)->id();
        $base = Str::limit(Str::slug(Cast::str($data['title'] ?? 'kurs')), 70, '');
        $slug = $base;
        for ($n = 2; LearningCourse::query()->where('organization_id', $organizationId)->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $data + ['organization_id' => $organizationId, 'slug' => $slug, 'status' => 'draft', 'created_by' => auth()->id()];
    }
}
