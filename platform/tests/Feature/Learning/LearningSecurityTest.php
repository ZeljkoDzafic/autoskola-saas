<?php

declare(strict_types=1);

namespace Tests\Feature\Learning;

use App\Models\LearningAssignment;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\Organization;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class LearningSecurityTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool, ProbesRls;

    public function test_rls_isolates_school_content_and_exposes_only_published_platform_pack(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();
        $this->publishedCourse($a, 'a-kurs', lessons: 1);
        $this->publishedCourse($b, 'b-kurs', lessons: 1);
        $this->publishedCourse(null, 'paket-objavljen', lessons: 1);
        DB::transaction(function (): void {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");
            LearningCourse::withoutGlobalScopes()->create(['organization_id' => null, 'slug' => 'paket-nacrt', 'category' => 'B', 'title' => 'Nacrt', 'status' => 'awaiting_review']);
            $draftCourse = LearningCourse::withoutGlobalScopes()->where('slug', 'paket-nacrt')->firstOrFail();
            LearningLesson::withoutGlobalScopes()->create(['organization_id' => null, 'course_id' => $draftCourse->id, 'slug' => 'nacrt-tema', 'title' => 'Nacrt tema', 'status' => 'awaiting_review']);
        });
        DB::selectOne("select set_config('autoskola.platform_operations', '', true)");

        $seen = $this->asRestrictedRole(function () use ($a): array {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $none = [DB::table('learning_courses')->count(), DB::table('learning_lessons')->count(), DB::table('learning_chapters')->count()];
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $a->id]);

            return [
                'none' => $none,
                'courses' => DB::table('learning_courses')->orderBy('slug')->pluck('slug')->all(),
                'lessons' => DB::table('learning_lessons')->orderBy('slug')->pluck('slug')->all(),
            ];
        });

        $this->assertSame([1, 1, 0], $seen['none'], 'bez konteksta se vidi samo objavljen globalni paket');
        $this->assertSame(['a-kurs', 'paket-objavljen'], $seen['courses']);
        $this->assertSame(['a-kurs-t1', 'paket-objavljen-t1'], $seen['lessons']);
    }

    public function test_school_cannot_write_platform_pack_or_other_schools_rows_under_rls(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();
        $courseB = $this->publishedCourse($b, 'b-kurs', lessons: 0);

        $this->asRestrictedRole(function () use ($a, $courseB): void {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $a->id]);
            foreach ([null, $courseB->organization_id] as $owner) {
                DB::beginTransaction();
                try {
                    DB::table('learning_courses')->insert(['organization_id' => $owner, 'slug' => 'upad-'.($owner === null ? 'p' : 'b'), 'category' => 'B', 'title' => 'x']);
                    $this->fail('upis u tudji ili globalni sadrzaj mora pasti');
                } catch (QueryException) {
                    $this->addToAssertionCount(1);
                } finally {
                    DB::rollBack();
                }
            }
            $this->assertSame(0, DB::table('learning_courses')->where('id', $courseB->id)->count());
            $this->assertSame(0, DB::table('learning_courses')->where('id', $courseB->id)->update(['title' => 'hakovano']));
        });
        $this->assertSame('Kurs b-kurs', DB::table('learning_courses')->where('id', $courseB->id)->value('title'));
    }

    public function test_progress_and_assignments_are_tenant_isolated(): void
    {
        $a = $this->school();
        [$studentA] = $this->student();
        $courseA = $this->publishedCourse($a, 'a', lessons: 1);
        $lessonA = LearningLesson::query()->where('course_id', $courseA->id)->firstOrFail();
        LearningProgress::create(['organization_id' => $a->id, 'student_id' => $studentA->id, 'lesson_id' => $lessonA->id, 'lesson_version' => 1, 'started_at' => now(), 'last_opened_at' => now()]);
        LearningAssignment::create(['organization_id' => $a->id, 'student_id' => $studentA->id, 'lesson_id' => $lessonA->id]);

        $b = Organization::factory()->create();
        $counts = $this->asRestrictedRole(function () use ($b, $a): array {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $b->id]);
            $other = [DB::table('learning_progress')->count(), DB::table('learning_assignments')->count()];
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $a->id]);

            return [$other, [DB::table('learning_progress')->count(), DB::table('learning_assignments')->count()]];
        });
        $this->assertSame([0, 0], $counts[0]);
        $this->assertSame([1, 1], $counts[1]);
    }

    public function test_scope_without_tenant_context_returns_only_platform_content(): void
    {
        $a = Organization::factory()->create();
        $this->publishedCourse($a, 'a', lessons: 0);
        app(TenantContext::class)->forget();
        $this->assertSame(0, LearningCourse::query()->count());
    }
}
