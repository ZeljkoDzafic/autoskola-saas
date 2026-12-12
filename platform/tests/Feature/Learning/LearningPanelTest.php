<?php

declare(strict_types=1);

namespace Tests\Feature\Learning;

use App\Domain\Learning\CourseCloner;
use App\Domain\Learning\LearningAssignments;
use App\Domain\Learning\LearningReport;
use App\Domain\Learning\StarterPack;
use App\Domain\Privacy\AccountErasure;
use App\Domain\Privacy\StudentDataExport;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class LearningPanelTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool;

    private function staffGet(User $staff, string $path)
    {
        return $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->get($path);
    }

    public function test_practice_panel_pages_render_for_staff_and_platform_page_for_admin(): void
    {
        $this->school();
        $staff = $this->staff('admin');
        $course = $this->publishedCourse($this->org, 'panel', lessons: 1);
        $own = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'moj', 'category' => 'B', 'title' => 'Moj kurs']);
        $lesson = LearningLesson::create(['organization_id' => $this->org->id, 'course_id' => $own->id, 'slug' => 't', 'title' => 'Moja tema', 'blocks' => [['type' => 'text', 'data' => ['body' => 'x']]]]);
        $this->selectOrganization($this->org->id);

        foreach (['ucenje-kursevi', 'ucenje-kursevi/create', 'ucenje-kursevi/'.$own->id.'/edit', 'ucenje-teme', 'ucenje-teme/create', 'ucenje-teme/'.$lesson->id.'/edit', 'ucenje-obavezne-teme', 'ucenje-izvjestaj'] as $path) {
            $this->staffGet($staff, '/practice/'.$path)->assertOk();
        }
        $this->staffGet($staff, '/practice/ucenje-kursevi')->assertSee('Moj kurs')->assertSee($course->title);

        $admin = User::factory()->create(['is_platform_admin' => true]);
        app(StarterPack::class)->install();
        $this->actingAs($admin)->get('/platform/ucenje-paket')->assertOk()->assertSee('Teorija za kategoriju B');
        $this->actingAs($staff)->get('/platform/ucenje-paket')->assertForbidden();
    }

    public function test_school_cannot_edit_platform_pack_but_can_clone_it_as_draft(): void
    {
        $this->school();
        $staff = $this->staff('admin');
        $pack = $this->publishedCourse(null, 'paket-b', 'B', 2);
        DB::selectOne("select set_config('autoskola.platform_operations', '', true)");
        $this->selectOrganization($this->org->id);

        $this->staffGet($staff, '/practice/ucenje-kursevi/'.$pack->id.'/edit')->assertForbidden();

        $copy = app(CourseCloner::class)->clone($pack, $this->org->id, $staff);
        $this->assertSame($this->org->id, $copy->organization_id);
        $this->assertSame('draft', $copy->status);
        $lessons = LearningLesson::query()->where('course_id', $copy->id)->get();
        $this->assertCount(2, $lessons);
        $this->assertSame(['draft'], $lessons->pluck('status')->unique()->all());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'learning.course.cloned', 'acting_organization_id' => $this->org->id]);
    }

    public function test_progress_report_assignments_and_csv_export(): void
    {
        $this->school();
        $staff = $this->staff('admin');
        [$student, , $studentUser] = $this->student();
        $course = $this->publishedCourse($this->org, 'izv', 'B', 2);
        $lessons = LearningLesson::query()->where('course_id', $course->id)->orderBy('sort_order')->get();
        LearningProgress::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'lesson_id' => $lessons[0]->id, 'lesson_version' => 1, 'started_at' => now(), 'last_opened_at' => now(), 'read_at' => now()]);
        app(LearningAssignments::class)->assign($student, $lessons[1], $staff, now()->subDay());

        $rows = app(LearningReport::class)->rows($this->org->id);
        $this->assertCount(1, $rows);
        $this->assertEquals(['read' => 1, 'total' => 2, 'percent' => 50, 'assigned' => 1, 'overdue' => 1], array_intersect_key($rows[0], array_flip(['read', 'total', 'percent', 'assigned', 'overdue'])));

        $this->staffGet($staff, '/practice/ucenje-izvjestaj')->assertOk()->assertSee($student->last_name);
        $csv = $this->staffGet($staff, '/practice/ucenje/izvjestaj.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString($student->last_name, $csv);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'learning.report_exported']);
        $this->actingAs($studentUser)->withSession(['active_organization_id' => $this->org->id])->get('/practice/ucenje/izvjestaj.csv')->assertForbidden();
    }

    public function test_privacy_export_and_erasure_cover_learning_data(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        $course = $this->publishedCourse($this->org, 'p', lessons: 1);
        $lesson = LearningLesson::query()->where('course_id', $course->id)->firstOrFail();
        LearningProgress::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'lesson_id' => $lesson->id, 'lesson_version' => 1, 'started_at' => now(), 'last_opened_at' => now()]);
        app(LearningAssignments::class)->assign($student, $lesson, $this->staff());

        $export = app(StudentDataExport::class)->build($user);
        $school = $export['schools'][0];
        $this->assertCount(1, $school['learning_progress']);
        $this->assertCount(1, $school['learning_assignments']);

        app(AccountErasure::class)->execute($user);
        $this->assertSame(0, DB::table('learning_progress')->where('student_id', $student->id)->count());
        $this->assertSame(0, DB::table('learning_assignments')->where('student_id', $student->id)->count());
    }
}
