<?php

declare(strict_types=1);

namespace Tests\Feature\Learning;

use App\Domain\Learning\ContentStatus;
use App\Domain\Learning\ContentTransitionException;
use App\Domain\Learning\ContentWorkflow;
use App\Domain\Learning\LessonBlocks;
use App\Domain\Learning\LessonGraphics;
use App\Domain\Learning\StarterPack;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningLessonRevision;
use App\Models\User;
use App\Support\SafeSvg;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class LearningContentTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool;

    private function platform(callable $work): mixed
    {
        return DB::transaction(function () use ($work): mixed {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");

            return $work();
        });
    }

    public function test_every_graphic_is_own_safe_svg_with_a_label_in_every_language(): void
    {
        $keys = array_merge(LessonGraphics::signKeys(), LessonGraphics::schemeKeys());
        $this->assertGreaterThan(20, count($keys));
        foreach ($keys as $key) {
            $svg = LessonGraphics::svg($key);
            $this->assertNotSame('', $svg, $key);
            $this->assertSame([], SafeSvg::problems($svg), $key);
            $this->assertStringNotContainsString('<text', $svg);
            foreach (['bs', 'sr', 'hr', 'sl', 'mk', 'en'] as $locale) {
                $label = (string) __('learning.graphics.'.$key, [], $locale);
                $this->assertNotSame('learning.graphics.'.$key, $label, $locale.' '.$key);
            }
        }
        $this->assertSame('', LessonGraphics::svg('sign.not_a_thing'));
    }

    public function test_block_validation_rejects_unsafe_svg_and_missing_alt_and_unknown_graphics(): void
    {
        $this->assertSame(['empty'], LessonBlocks::problems([]));
        $ok = [['type' => 'text', 'data' => ['body' => 'Tekst']], ['type' => 'sign', 'data' => ['key' => 'priority.stop']], ['type' => 'image', 'data' => ['svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="5" height="5"/></svg>', 'alt' => 'Kvadrat']]];
        $this->assertSame([], LessonBlocks::problems($ok));

        $bad = [
            ['type' => 'image', 'data' => ['svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script></svg>', 'alt' => 'x']],
            ['type' => 'image', 'data' => ['svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="5" height="5"/></svg>']],
            ['type' => 'sign', 'data' => ['key' => 'nema.tog']],
            ['type' => 'video', 'data' => []],
        ];
        $problems = LessonBlocks::problems($bad);
        $this->assertCount(4, $problems);
        $this->assertStringContainsString('unsafe_svg', $problems[0]);
        $this->assertStringContainsString('alt_required', $problems[1]);
    }

    public function test_starter_pack_installs_as_unpublished_awaiting_review_with_verification_markers_and_is_idempotent(): void
    {
        $stats = app(StarterPack::class)->install();
        $this->assertSame(1, $stats['courses']);
        $this->assertSame(12, $stats['lessons_created']);

        $this->platform(function (): void {
            $course = LearningCourse::withoutGlobalScopes()->whereNull('organization_id')->firstOrFail();
            $this->assertSame('B', $course->category);
            $this->assertSame('awaiting_review', $course->status);
            $this->assertNull($course->reviewed_by);
            $lessons = LearningLesson::withoutGlobalScopes()->whereNull('organization_id')->get();
            $this->assertCount(12, $lessons);
            foreach ($lessons as $lesson) {
                $this->assertSame('awaiting_review', $lesson->status, $lesson->slug);
                $this->assertNull($lesson->published_at);
                $this->assertTrue($lesson->needsVerification(), $lesson->slug.' mora imati [PROVJERA]');
                $this->assertSame([], LessonBlocks::problems($lesson->blocks ?? []), $lesson->slug);
                $this->assertNotEmpty($lesson->question_areas);
            }
            // preduslovi su prevedeni u id-eve
            $rule = $lessons->firstWhere('slug', 'prvenstvo-prolaza');
            $this->assertCount(1, $rule->prerequisite_ids);
            $this->assertSame('scenario.intersection_right_hand', $rule->simulator_scenario);
        });

        $again = app(StarterPack::class)->install();
        $this->assertSame(0, $again['lessons_created']);
        $this->assertSame(0, $again['lessons_updated']);
        $this->platform(fn () => $this->assertSame(12, LearningLesson::withoutGlobalScopes()->whereNull('organization_id')->count()));
    }

    public function test_starter_pack_never_touches_approved_lessons(): void
    {
        app(StarterPack::class)->install();
        $this->platform(function (): void {
            $reviewer = User::factory()->create();
            LearningLesson::withoutGlobalScopes()->where('slug', 'ekoloska-voznja')->update(['title' => 'Stručno izmijenjeno', 'status' => 'published', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()]);
        });
        $stats = app(StarterPack::class)->install();
        $this->assertSame(1, $stats['lessons_kept']);
        $this->platform(fn () => $this->assertSame('Stručno izmijenjeno', LearningLesson::withoutGlobalScopes()->where('slug', 'ekoloska-voznja')->value('title')));
    }

    public function test_database_refuses_reviewed_or_published_content_without_a_reviewer(): void
    {
        $this->school();
        $course = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'x', 'category' => 'B', 'title' => 'X']);
        $this->expectException(QueryException::class);
        DB::transaction(fn () => $course->forceFill(['status' => 'published'])->save());
    }

    public function test_workflow_requires_review_before_publish_and_blocks_verification_markers(): void
    {
        $this->school();
        $author = $this->staff();
        $reviewer = $this->staff('instructor');
        $course = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'k', 'category' => 'B', 'title' => 'Kurs', 'created_by' => $author->id]);
        $lesson = LearningLesson::create([
            'organization_id' => $this->org->id, 'course_id' => $course->id, 'slug' => 't', 'title' => 'Tema', 'created_by' => $author->id,
            'blocks' => [['type' => 'text', 'data' => ['body' => 'Opšte pravilo. [PROVJERA] broj']]],
        ]);
        $flow = app(ContentWorkflow::class);

        try {
            $flow->publish($lesson, $author);
            $this->fail('nacrt se ne moze objaviti');
        } catch (ContentTransitionException) {
            $this->assertSame('draft', $lesson->fresh()->status);
        }

        $flow->submit($lesson, $author);
        $this->assertSame('awaiting_review', $lesson->fresh()->status);
        try {
            $flow->approve($lesson->fresh(), $reviewer);
            $this->fail('oznaka [PROVJERA] blokira odobravanje');
        } catch (ContentTransitionException) {
            $this->assertSame('awaiting_review', $lesson->fresh()->status);
        }

        $lesson->refresh()->update(['blocks' => [['type' => 'text', 'data' => ['body' => 'Opšte pravilo bez oznake.']]]]);
        $this->assertSame('awaiting_review', $lesson->fresh()->status, 'izmjena teme koja čeka pregled ostaje na čekanju');
        $flow->approve($lesson->fresh(), $reviewer, 'Pregledano');
        $fresh = $lesson->fresh();
        $this->assertSame('reviewed', $fresh->status);
        $this->assertSame($reviewer->id, $fresh->reviewed_by);
        $flow->publish($fresh, $reviewer);
        $this->assertTrue($lesson->fresh()->isPublished());
        $this->assertNotNull($lesson->fresh()->published_at);

        $flow->unpublish($lesson->fresh(), $reviewer);
        $this->assertSame('reviewed', $lesson->fresh()->status);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'learning.lesson.published', 'acting_organization_id' => $this->org->id]);
    }

    public function test_separate_reviewer_can_be_required(): void
    {
        config(['learning.require_separate_reviewer' => true]);
        $this->school();
        $author = $this->staff();
        $course = LearningCourse::create(['organization_id' => $this->org->id, 'slug' => 'k', 'category' => 'B', 'title' => 'Kurs', 'created_by' => $author->id]);
        $lesson = LearningLesson::create(['organization_id' => $this->org->id, 'course_id' => $course->id, 'slug' => 't', 'title' => 'T', 'created_by' => $author->id, 'blocks' => [['type' => 'text', 'data' => ['body' => 'a']]]]);
        $flow = app(ContentWorkflow::class);
        $flow->submit($lesson, $author);
        $this->expectException(ContentTransitionException::class);
        $flow->approve($lesson->fresh(), $author);
    }

    public function test_content_changes_bump_version_write_history_and_unpublish_the_lesson(): void
    {
        $org = $this->school();
        $course = $this->publishedCourse($org, 'v', lessons: 1);
        $lesson = LearningLesson::query()->where('course_id', $course->id)->firstOrFail();
        $this->assertSame(1, $lesson->version);
        $this->assertTrue($lesson->isPublished());

        $lesson->update(['sort_order' => 50]);
        $this->assertSame(1, $lesson->fresh()->version, 'raspored ne mijenja verziju');
        $this->assertTrue($lesson->fresh()->isPublished());

        $lesson->update(['blocks' => [['type' => 'text', 'data' => ['body' => 'Novi tekst']]]]);
        $fresh = $lesson->fresh();
        $this->assertSame(2, $fresh->version);
        $this->assertSame('draft', $fresh->status);
        $this->assertNull($fresh->reviewed_by);
        $this->assertSame([1, 2], LearningLessonRevision::query()->where('lesson_id', $lesson->id)->orderBy('version')->pluck('version')->all());
    }

    public function test_status_labels_exist_in_every_language(): void
    {
        foreach (['bs', 'sr', 'hr', 'sl', 'mk', 'en'] as $locale) {
            foreach (ContentStatus::cases() as $status) {
                $this->assertNotSame('learning.status.'.$status->value, (string) __('learning.status.'.$status->value, [], $locale), $locale);
            }
        }
    }
}
