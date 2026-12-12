<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\PracticeTest;
use App\Domain\Training\SpacedRepetition;
use App\Models\Organization;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class SpacedRepetitionTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private QuestionBank $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school();
        $this->bank = QuestionBank::create([
            'organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'Skola',
            'exam_question_count' => 5, 'exam_minutes' => 10, 'pass_percent' => 80,
        ]);
    }

    /** @return list<Question> */
    private function questions(int $count): array
    {
        $out = [];
        foreach (range(1, $count) as $i) {
            $q = Question::create(['organization_id' => $this->org->id, 'question_bank_id' => $this->bank->id, 'category' => 'B', 'area' => 'Znakovi', 'question_text' => "P $i", 'correct_answer' => 'T']);
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'T', 'is_correct' => true, 'sort_order' => 0]);
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'N', 'is_correct' => false, 'sort_order' => 1]);
            $out[] = $q;
        }

        return $out;
    }

    /** @return array<string, string> */
    private function answerAll($attempt, bool $correct): array
    {
        $out = [];
        foreach ($attempt->question_snapshot as $q) {
            $out[$q['id']] = collect($q['options'])->firstWhere('correct', $correct)['id'];
        }

        return $out;
    }

    public function test_next_box_and_due_date_follow_the_documented_intervals(): void
    {
        $today = CarbonImmutable::parse('2027-03-01');

        $this->assertSame(['box' => 1, 'due' => '2027-03-02'], ['box' => SpacedRepetition::next(3, false, $today)['box'], 'due' => SpacedRepetition::next(3, false, $today)['due_on']->toDateString()]);
        $this->assertSame([2, '2027-03-04'], [SpacedRepetition::next(1, true, $today)['box'], SpacedRepetition::next(1, true, $today)['due_on']->toDateString()]);
        $this->assertSame([5, '2027-03-31'], [SpacedRepetition::next(5, true, $today)['box'], SpacedRepetition::next(5, true, $today)['due_on']->toDateString()], 'last box stays');

        config(['training.review.intervals' => [2, 5]]);
        $this->assertSame([2, '2027-03-06'], [SpacedRepetition::next(1, true, $today)['box'], SpacedRepetition::next(1, true, $today)['due_on']->toDateString()], 'intervals are configurable');
    }

    public function test_only_mistakes_enter_the_schedule_and_correct_answers_promote_them(): void
    {
        [$student] = $this->student();
        [$q1, $q2] = $this->questions(2);
        $review = app(SpacedRepetition::class);
        $day = CarbonImmutable::parse('2027-03-01 10:00', 'UTC');

        $review->record($this->org->id, $student->id, [$q1->id => false, $q2->id => true], $day);
        $this->assertSame(1, DB::table('student_question_state')->count(), 'correct untracked question is not tracked');
        $row = DB::table('student_question_state')->first();
        $this->assertSame([1, '2027-03-02', 1, 0], [$row->box, $row->due_on, $row->times_wrong, $row->times_correct]);

        $review->record($this->org->id, $student->id, [$q1->id => true], $day->addDay());
        $review->record($this->org->id, $student->id, [$q1->id => true], $day->addDays(4));
        $review->record($this->org->id, $student->id, [$q1->id => true], $day->addDays(11));
        $row = DB::table('student_question_state')->first();
        $this->assertSame(4, (int) $row->box);
        $this->assertSame(['tracked' => 1, 'mastered' => 1, 'due' => 0], $review->summary($student, $day->addDays(11)));

        $review->record($this->org->id, $student->id, [$q1->id => false], $day->addDays(12));
        $this->assertSame(1, (int) DB::table('student_question_state')->value('box'), 'a mistake resets to box 1');
    }

    public function test_due_mode_works_with_a_tiny_bank_and_updates_state_on_submit(): void
    {
        [$student] = $this->student();
        $this->questions(3);
        $tests = app(PracticeTest::class);

        try {
            $tests->start($student, $this->bank->id, 'due');
            $this->fail('nothing is due yet');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bank', $e->errors());
        }

        $attempt = $tests->start($student, $this->bank->id, 'random');
        $tests->submit($attempt, $this->answerAll($attempt, false));
        $this->assertSame(3, DB::table('student_question_state')->count());

        CarbonImmutable::setTestNow(now()->addDays(2));
        $due = $tests->start($student, $this->bank->id, 'due');
        $this->assertSame('due', $due->mode);
        $this->assertCount(3, $due->question_snapshot);
        $tests->submit($due, $this->answerAll($due, true));
        $this->assertSame([2, 2, 2], DB::table('student_question_state')->pluck('box')->map(fn ($b) => (int) $b)->all());
        $this->assertSame(0, app(SpacedRepetition::class)->summary($student)['due']);
        CarbonImmutable::setTestNow();
    }

    public function test_history_before_the_schedule_is_backfilled_once(): void
    {
        [$student] = $this->student();
        $qs = $this->questions(2);
        $attempt = app(PracticeTest::class)->start($student, $this->bank->id, 'random');
        app(PracticeTest::class)->submit($attempt, $this->answerAll($attempt, false));
        DB::table('student_question_state')->delete();

        $review = app(SpacedRepetition::class);
        $this->assertSame(2, $review->summary($student)['due'], 'summary seeds from wrong answers in history');
        $review->backfill($student);
        $this->assertSame(2, DB::table('student_question_state')->count(), 'idempotent');
        $this->assertCount(2, $qs);
    }

    public function test_state_is_tenant_isolated_under_rls(): void
    {
        [$student] = $this->student();
        [$q] = $this->questions(1);
        app(SpacedRepetition::class)->record($this->org->id, $student->id, [$q->id => false]);
        $mine = $this->org;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $none = DB::table('student_question_state')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('student_question_state')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine->id]);

            return [$none, $foreign, DB::table('student_question_state')->count()];
        });
        $this->assertSame([0, 0, 1], $counts);
    }

    public function test_review_summary_endpoint_and_portal_render(): void
    {
        [$student, , $user] = $this->student();
        [$q] = $this->questions(1);
        app(SpacedRepetition::class)->record($this->org->id, $student->id, [$q->id => false], CarbonImmutable::now()->subDays(2));

        $token = $user->createToken('t', ['student'])->plainTextToken;
        $this->withToken($token)->withHeader('X-Organization-ID', $this->org->id)->getJson('/public/student/review')
            ->assertOk()->assertJsonPath('data.tracked', 1)->assertJsonPath('data.due', 1);

        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])->get('/student/testovi')
            ->assertOk()->assertSee(__('smart.review.title'))->assertSee(__('training.modes.due'), false);
    }
}
