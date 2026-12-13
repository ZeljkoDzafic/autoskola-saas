<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Models\LearningChapter;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\User;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kopira objavljeni kurs (npr. pocetni paket platforme) u sadrzaj skole kao NACRT: skola preuzima odgovornost za tekst,
 * mijenja ga po svom entitetu/kantonu i sama ga stručno odobrava prije objave. Preduslovi se prevode na nove teme.
 */
final class CourseCloner
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function clone(LearningCourse $source, string $organizationId, User $by): LearningCourse
    {
        /** @var LearningCourse $copy */
        $copy = DB::transaction(function () use ($source, $organizationId, $by): LearningCourse {
            $copy = LearningCourse::create([
                'organization_id' => $organizationId, 'slug' => $this->freeSlug($organizationId, $source->slug),
                'category' => $source->category, 'title' => $source->title, 'summary' => $source->summary, 'translations' => $source->translations ?? [],
                'sort_order' => $source->sort_order, 'status' => ContentStatus::Draft->value, 'created_by' => $by->id,
            ]);
            $chapters = [];
            foreach (LearningChapter::query()->where('course_id', $source->id)->orderBy('sort_order')->get() as $chapter) {
                $chapters[$chapter->id] = LearningChapter::create([
                    'organization_id' => $organizationId, 'course_id' => $copy->id, 'slug' => $chapter->slug, 'title' => $chapter->title,
                    'summary' => $chapter->summary, 'translations' => $chapter->translations ?? [], 'sort_order' => $chapter->sort_order,
                ])->id;
            }
            $map = [];
            $lessons = LearningLesson::query()->where('course_id', $source->id)->where('status', ContentStatus::Published->value)->orderBy('sort_order')->get();
            foreach ($lessons as $lesson) {
                $map[$lesson->id] = LearningLesson::create([
                    'organization_id' => $organizationId, 'course_id' => $copy->id, 'chapter_id' => $chapters[$lesson->chapter_id ?? ''] ?? null, 'slug' => $lesson->slug,
                    'title' => $lesson->title, 'summary' => $lesson->summary, 'estimated_minutes' => $lesson->estimated_minutes, 'blocks' => $lesson->blocks ?? [],
                    'question_areas' => $lesson->question_areas ?? [], 'simulator_scenario' => $lesson->simulator_scenario, 'translations' => $lesson->translations ?? [],
                    'sort_order' => $lesson->sort_order, 'status' => ContentStatus::Draft->value, 'created_by' => $by->id,
                ])->id;
            }
            foreach ($lessons as $lesson) {
                $ids = array_values(array_filter(array_map(fn (string $id): ?string => $map[$id] ?? null, $lesson->prerequisite_ids ?? [])));
                if ($ids !== []) {
                    LearningLesson::query()->whereKey($map[$lesson->id])->update(['prerequisite_ids' => $ids]);
                }
            }

            return $copy;
        });

        $this->audit->record(new AuditEvent(
            action: 'learning.course.cloned', resourceType: 'learning_courses', resourceId: $copy->id,
            context: ['source_id' => $source->id, 'platform_pack' => $source->organization_id === null], actorUserId: $by->id, actingOrganizationId: $organizationId,
        ));
        $this->audit->flush();

        return $copy;
    }

    private function freeSlug(string $organizationId, string $base): string
    {
        $slug = $base;
        $n = 2;
        while (LearningCourse::withoutGlobalScopes()->where('organization_id', $organizationId)->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 70, '').'-'.$n++;
        }

        return $slug;
    }
}
