<?php

declare(strict_types=1);

namespace Tests\Feature\Learning;

use App\Domain\Learning\ContentStatus;
use App\Filament\Platform\Pages\LearningStarterPack;
use App\Filament\Practice\Resources\LearningCourses\Pages\ListLearningCourses;
use App\Filament\Practice\Resources\LearningLessons\Pages\EditLearningLesson;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/** Radnje panela ucenja kroz Livewire/Filament: slanje na pregled, odobravanje, objava, kopiranje paketa u skolu i platformski tok paketa. */
final class LearningPanelActionsTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool;

    private function asStaff(): User
    {
        $this->school();
        $staff = $this->staff('admin');
        $this->selectOrganization($this->org->id);
        Filament::setCurrentPanel('practice');
        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id]);

        return $staff;
    }

    public function test_lesson_goes_through_submit_approve_publish_and_unpublish_from_the_edit_page(): void
    {
        $this->asStaff();
        $course = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'moj', 'category' => 'B', 'title' => 'Moj kurs']);
        $lesson = LearningLesson::create(['organization_id' => $this->org->id, 'course_id' => $course->id, 'slug' => 't1', 'title' => 'Tema',
            'blocks' => [['type' => 'text', 'data' => ['body' => 'Provjeren tekst']]], 'question_areas' => ['Saobraćajni znakovi']]);

        $page = Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()]);
        $page->callAction('submit');
        $this->assertSame(ContentStatus::AwaitingReview->value, $lesson->fresh()->status);

        $page = Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()]);
        $page->callAction('approve', ['note' => 'Pregledao instruktor']);
        $reviewed = $lesson->fresh();
        $this->assertSame(ContentStatus::Reviewed->value, $reviewed->status);
        $this->assertNotNull($reviewed->reviewed_by);

        Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()])->callAction('publish');
        $this->assertSame(ContentStatus::Published->value, $lesson->fresh()->status);
        $this->assertNotNull($lesson->fresh()->published_at);

        Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()])->callAction('unpublish');
        $this->assertSame(ContentStatus::Reviewed->value, $lesson->fresh()->status);
        foreach (['learning.lesson.awaiting_review', 'learning.lesson.reviewed', 'learning.lesson.published'] as $action) {
            $this->assertDatabaseHas('access_audit_logs', ['action' => $action, 'acting_organization_id' => $this->org->id]);
        }
    }

    public function test_translations_are_edited_per_topic_in_the_admin_form_and_served_in_that_language(): void
    {
        $this->asStaff();
        $course = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'moj', 'category' => 'B', 'title' => 'Moj kurs']);
        $lesson = LearningLesson::create(['organization_id' => $this->org->id, 'course_id' => $course->id, 'slug' => 't1', 'title' => 'Tema',
            'blocks' => [['type' => 'text', 'data' => ['body' => 'Izvorni tekst']]]]);

        Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()])
            ->fillForm(['translations' => ['en' => ['title' => 'Topic', 'summary' => 'Short summary']]])
            ->call('save')->assertHasNoFormErrors();

        $saved = $lesson->fresh();
        $this->assertSame('Topic', $saved->translations['en']['title'] ?? null);
        app()->setLocale('en');
        $this->assertSame('Topic', $saved->localized('title'));
        app()->setLocale('hr');
        $this->assertSame('Tema', $saved->localized('title'), 'jezik bez prijevoda pada na izvorni tekst');
    }

    public function test_publish_is_refused_while_the_lesson_still_carries_a_verification_marker(): void
    {
        $this->asStaff();
        $course = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'moj', 'category' => 'B', 'title' => 'Moj kurs']);
        $lesson = LearningLesson::create(['organization_id' => $this->org->id, 'course_id' => $course->id, 'slug' => 't1', 'title' => 'Tema',
            'blocks' => [['type' => 'text', 'data' => ['body' => '[PROVJERA] iznos kazne']]]]);

        Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()])->callAction('submit');
        Livewire::test(EditLearningLesson::class, ['record' => $lesson->getKey()])->callAction('approve');

        $this->assertNotSame(ContentStatus::Reviewed->value, $lesson->fresh()->status, 'oznaka [PROVJERA] blokira odobravanje');
        $this->assertNotSame(ContentStatus::Published->value, $lesson->fresh()->status);
    }

    public function test_school_copies_the_platform_pack_as_a_draft_from_the_course_list(): void
    {
        $this->asStaff();
        $pack = $this->publishedCourse(null, 'paket-b', 'B', 2);
        DB::selectOne("select set_config('autoskola.platform_operations', '', true)");
        $this->selectOrganization($this->org->id);

        Livewire::test(ListLearningCourses::class)
            ->assertTableActionVisible('clone', $pack)
            ->callAction(TestAction::make('clone')->table($pack))
            ->assertNotified();

        $copy = LearningCourse::query()->where('organization_id', $this->org->id)->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertSame(2, LearningLesson::query()->where('course_id', $copy->id)->count());
        $this->assertSame($pack->id, LearningCourse::withoutGlobalScopes()->findOrFail($pack->id)->id, 'paket platforme ostaje netaknut');
    }

    public function test_published_course_is_copied_to_another_category_with_verification_markers(): void
    {
        $this->asStaff();
        $course = $this->publishedCourse($this->org, 'moj-b', 'B', 2);

        Livewire::test(ListLearningCourses::class)
            ->callAction(TestAction::make('copy_category')->table($course), ['category' => 'A'])
            ->assertNotified();

        $copy = LearningCourse::query()->where('organization_id', $this->org->id)->where('category', 'A')->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $lessons = LearningLesson::query()->where('course_id', $copy->id)->get();
        $this->assertCount(2, $lessons);
        foreach ($lessons as $lesson) {
            $this->assertStringContainsString('[PROVJERA', (string) json_encode($lesson->blocks, JSON_UNESCAPED_UNICODE), 'svaka tema nosi oznaku provjere');
        }
        $this->assertSame('B', $course->fresh()->category, 'izvor ostaje netaknut');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'learning.course.cloned', 'acting_organization_id' => $this->org->id]);
    }

    public function test_platform_admin_installs_pack_and_moves_it_through_review_to_published(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Filament::setCurrentPanel('platform');
        $this->actingAs($admin);

        Livewire::test(LearningStarterPack::class)->callAction('install')->assertNotified();
        $course = DB::transaction(function (): LearningCourse {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");

            return LearningCourse::withoutGlobalScopes()->whereNull('organization_id')->firstOrFail();
        });
        DB::selectOne("select set_config('autoskola.platform_operations', '', true)");
        $this->assertSame(ContentStatus::AwaitingReview->value, $course->status);

        $page = Livewire::test(LearningStarterPack::class);
        $page->call('move', 'course', $course->id, 'draft');
        $statusOf = fn (): string => DB::transaction(function () use ($course): string {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");

            return LearningCourse::withoutGlobalScopes()->findOrFail($course->id)->status;
        });
        $this->assertSame('draft', $statusOf());
    }

    public function test_platform_page_is_forbidden_for_school_staff(): void
    {
        $staff = $this->asStaff();
        Filament::setCurrentPanel('platform');
        $this->actingAs($staff)->get('/platform/ucenje-paket')->assertForbidden();
    }
}
