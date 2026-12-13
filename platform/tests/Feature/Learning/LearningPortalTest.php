<?php

declare(strict_types=1);

namespace Tests\Feature\Learning;

use App\Domain\Learning\LearningAssignments;
use App\Domain\Learning\LearningCatalog;
use App\Domain\Learning\LearningRecommendations;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\Organization;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class LearningPortalTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool;

    private LearningCourse $course;

    private Student $student;

    private User $user;

    /** @var list<LearningLesson> */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school();
        [$this->student, , $this->user] = $this->student();
        $this->course = $this->publishedCourse($this->org, 'kurs-b', 'B', 2);
        $this->lessons = LearningLesson::query()->where('course_id', $this->course->id)->orderBy('sort_order')->get()->all();
        $this->lessons[1]->update(['prerequisite_ids' => [$this->lessons[0]->id]]);
        $this->questionsIn($this->org, 'Saobracajni znakovi', 6);
        $this->selectOrganization($this->org->id);
    }

    private function as(?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)->withSession(['active_organization_id' => $this->org->id]);
    }

    /** @return array<string, string> */
    private function answers(TestAttempt $attempt, bool $correct): array
    {
        $out = [];
        foreach ($attempt->question_snapshot as $q) {
            $out[$q['id']] = collect($q['options'])->firstWhere('correct', $correct)['id'];
        }

        return $out;
    }

    public function test_course_list_progress_prerequisites_and_resume(): void
    {
        $this->as()->get('/student/ucenje')->assertOk()->assertSee($this->course->title)->assertSee('0 %');
        $this->as()->get('/student/ucenje/kurs/'.$this->course->id)->assertOk()->assertSee($this->lessons[0]->title);

        // druga tema je zakljucana dok se prva ne procita
        $this->as()->get('/student/ucenje/tema/'.$this->lessons[1]->id)->assertRedirect('/student/ucenje/kurs/'.$this->course->id);
        $this->as()->get('/student/ucenje/tema/'.$this->lessons[0]->id)->assertOk()->assertSee('Tekst teme 1')->assertSee(__('learning.portal.mark_read'));
        $this->assertSame($this->lessons[0]->id, app(LearningCatalog::class)->resume($this->student)?->id, 'otvorena a neprocitana tema je nastavak');

        $this->as()->post('/student/ucenje/tema/'.$this->lessons[0]->id.'/procitano')->assertRedirect();
        $this->assertNotNull(LearningProgress::query()->where('lesson_id', $this->lessons[0]->id)->value('read_at'));
        $this->as()->get('/student/ucenje/tema/'.$this->lessons[1]->id)->assertOk();
        $this->as()->post('/student/ucenje/tema/'.$this->lessons[1]->id.'/procitano')->assertRedirect();

        // pitanja postoje, pa tema nije "gotova" dok kviz nije polozen
        $detail = app(LearningCatalog::class)->course($this->student, $this->course);
        $this->assertSame(0, $detail['done']);
        $this->assertSame(2, $detail['read']);
    }

    public function test_quiz_pass_updates_progress_and_course_percent(): void
    {
        $lesson = $this->lessons[0];
        $this->as()->post('/student/ucenje/tema/'.$lesson->id.'/kviz')->assertRedirect();
        $attempt = TestAttempt::query()->where('learning_lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame('practice', $attempt->mode);
        $this->as()->post('/student/testovi/'.$attempt->id, ['answers' => $this->answers($attempt, true)])->assertRedirect();

        $progress = LearningProgress::query()->where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertSame(100, $progress->quiz_best_percent);
        $this->assertNotNull($progress->quiz_passed_at);
        $this->assertSame(50, app(LearningCatalog::class)->course($this->student, $this->course)['percent']);
    }

    public function test_attempt_page_and_history_link_back_to_the_lesson_after_the_quiz(): void
    {
        $lesson = $this->lessons[0];
        $this->as()->post('/student/ucenje/tema/'.$lesson->id.'/kviz')->assertRedirect();
        $attempt = TestAttempt::query()->where('learning_lesson_id', $lesson->id)->firstOrFail();
        $this->as()->post('/student/testovi/'.$attempt->id, ['answers' => $this->answers($attempt, true)])->assertRedirect();

        $back = route('student.learning.lesson', ['lesson' => $lesson->id]);
        $this->as()->get('/student/testovi/'.$attempt->id)->assertOk()->assertSee($back, false)->assertSee(__('training.back_to_lesson'));
        $this->as()->get('/student/testovi')->assertOk()->assertSee($back, false);
    }

    public function test_weak_area_produces_a_repeat_topic_recommendation(): void
    {
        $lesson = $this->lessons[0];
        $this->as()->post('/student/ucenje/tema/'.$lesson->id.'/kviz')->assertRedirect();
        $attempt = TestAttempt::query()->where('learning_lesson_id', $lesson->id)->firstOrFail();
        $this->as()->post('/student/testovi/'.$attempt->id, ['answers' => $this->answers($attempt, false)])->assertRedirect();

        $this->assertNull(LearningProgress::query()->where('lesson_id', $lesson->id)->value('quiz_passed_at'));
        $recommended = app(LearningRecommendations::class)->forStudent($this->student);
        $this->assertNotEmpty($recommended);
        $this->assertSame('weak_area', $recommended[0]['reason']);
        $this->as()->get('/student/ucenje')->assertOk()->assertSee(__('learning.portal.recommend'));
    }

    public function test_students_only_see_published_content_of_their_category_and_own_progress(): void
    {
        $draft = LearningLesson::query()->where('course_id', $this->course->id)->firstOrFail();
        $unpublished = LearningLesson::create(['organization_id' => $this->org->id, 'course_id' => $this->course->id, 'slug' => 'skica', 'title' => 'Skica teme', 'blocks' => [['type' => 'text', 'data' => ['body' => 'x']]]]);
        $this->as()->get('/student/ucenje/tema/'.$unpublished->id)->assertNotFound();
        $this->as()->get('/student/ucenje/kurs/'.$this->course->id)->assertDontSee('Skica teme');

        $other = $this->publishedCourse(Organization::factory()->create(), 'tudji');
        $this->selectOrganization($this->org->id);
        $this->as()->get('/student/ucenje/kurs/'.$other->id)->assertNotFound();

        // kurs kategorije C se ne prikazuje polazniku sa upisom B
        $c = $this->publishedCourse($this->org, 'kurs-c', 'C', 1);
        $this->as()->get('/student/ucenje')->assertDontSee($c->title);

        // napredak drugog polaznika je odvojen
        $this->as()->post('/student/ucenje/tema/'.$draft->id.'/procitano')->assertRedirect();
        [$second, , $secondUser] = $this->student();
        $this->assertSame(0, app(LearningCatalog::class)->course($second, $this->course)['read']);
        $this->as($secondUser)->get('/student/ucenje')->assertOk();
        $this->assertSame(1, LearningProgress::query()->where('student_id', $this->student->id)->count());
        $this->assertSame(0, LearningProgress::query()->where('student_id', $second->id)->count());
    }

    public function test_platform_pack_is_visible_only_when_published_and_bypasses_nothing(): void
    {
        $pack = $this->publishedCourse(null, 'paket-b', 'B', 1);
        $this->selectOrganization($this->org->id);
        $this->as()->get('/student/ucenje')->assertOk()->assertSee($pack->title)->assertSee(__('learning.portal.platform_pack'));

        DB::transaction(function () use ($pack): void {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");
            LearningCourse::withoutGlobalScopes()->whereKey($pack->id)->update(['status' => 'archived']);
        });
        $this->selectOrganization($this->org->id);
        $this->as()->get('/student/ucenje')->assertDontSee($pack->title);
    }

    public function test_required_topic_unlocks_and_shows_with_deadline(): void
    {
        $staff = $this->staff();
        app(LearningAssignments::class)->assign($this->student, $this->lessons[1], $staff, now()->addDays(3), 'Obavezno do petka');
        $this->as()->get('/student/ucenje')->assertOk()->assertSee(__('learning.portal.assigned'))->assertSee($this->lessons[1]->title);
        $this->as()->get('/student/ucenje/tema/'.$this->lessons[1]->id)->assertOk();
        $this->assertSame(1, DB::table('learning_assignments')->count());
        app(LearningAssignments::class)->assign($this->student, $this->lessons[1], $staff);
        $this->assertSame(1, DB::table('learning_assignments')->count(), 'dodjela je idempotentna');
    }

    public function test_simulator_link_is_a_placeholder_behind_a_flag(): void
    {
        $this->lessons[0]->update(['simulator_scenario' => 'scenario.test']);
        $this->as()->get('/student/ucenje/tema/'.$this->lessons[0]->id)->assertSee(__('learning.portal.simulator_soon'))->assertDontSee('scenario=scenario.test');
        config(['learning.simulator_links' => true, 'learning.simulator_url' => 'https://sim.example.test/start']);
        $this->as()->get('/student/ucenje/tema/'.$this->lessons[0]->id)->assertSee('https://sim.example.test/start?scenario=scenario.test', false);
    }

    public function test_lesson_page_is_light_and_never_leaks_review_blocks(): void
    {
        $lesson = $this->lessons[0];
        DB::table('learning_lessons')->where('id', $lesson->id)->update(['blocks' => json_encode([
            ['type' => 'text', 'data' => ['body' => '<script>alert(1)</script>']],
            ['type' => 'verify', 'data' => ['note' => '[PROVJERA] interna napomena']],
            ['type' => 'sign', 'data' => ['key' => 'priority.stop', 'caption' => 'STOP']],
        ])]);
        $page = $this->as()->get('/student/ucenje/tema/'.$lesson->id)->assertOk()->assertDontSee('interna napomena')->assertDontSee('<script>alert(1)</script>', false)->assertSee('<svg', false);
        $this->assertLessThan(200_000, strlen($page->getContent()));
    }
}
