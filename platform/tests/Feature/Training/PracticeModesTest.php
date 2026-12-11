<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\PracticeTest;
use App\Domain\Training\ProgressStats;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class PracticeModesTest extends DatabaseTestCase
{
    use BuildsSchool;

    private QuestionBank $bank;

    private Student $student;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school();
        [$this->student, , $this->user] = $this->student();
        $this->bank = QuestionBank::create([
            'organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'Skola',
            'exam_question_count' => 5, 'exam_minutes' => 10, 'pass_percent' => 80,
        ]);
    }

    /** @return list<Question> */
    private function questions(int $count, string $area = 'Znakovi'): array
    {
        $out = [];
        foreach (range(1, $count) as $i) {
            $q = Question::create([
                'organization_id' => $this->org->id, 'question_bank_id' => $this->bank->id, 'category' => 'B', 'area' => $area,
                'question_text' => "Pitanje $area $i", 'correct_answer' => 'Tacno', 'explanation' => "Objasnjenje $i",
            ]);
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'Tacno', 'is_correct' => true, 'sort_order' => 0]);
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'Netacno', 'is_correct' => false, 'sort_order' => 1]);
            $out[] = $q;
        }

        return $out;
    }

    private function as()
    {
        return $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);
    }

    /** @return array<string, string> pitanje => opcija; $wrong = broj pogresnih odgovora */
    private function answers(TestAttempt $attempt, int $wrong = 0): array
    {
        $out = [];
        foreach ($attempt->question_snapshot as $i => $question) {
            $pick = collect($question['options'])->firstWhere('correct', $i >= $wrong);
            $out[$question['id']] = $pick['id'];
        }

        return $out;
    }

    public function test_exam_mode_is_timed_has_pass_mark_and_passes_or_fails(): void
    {
        $this->questions(8);
        $tests = app(PracticeTest::class);

        $attempt = $tests->start($this->student, $this->bank->id, 'exam');
        $this->assertSame(5, count($attempt->question_snapshot));
        $this->assertSame(600, $attempt->time_limit_seconds);
        $this->assertSame(80, $attempt->pass_percent);
        $this->assertGreaterThan(0, $tests->secondsLeft($attempt));

        $tests->submit($attempt, $this->answers($attempt, 0));
        $attempt->refresh();
        $this->assertSame(5, $attempt->score);
        $this->assertTrue($attempt->passed);

        $second = $tests->start($this->student, $this->bank->id, 'exam');
        $tests->submit($second, $this->answers($second, 2));
        $this->assertFalse($second->refresh()->passed);
        $this->assertSame(3, $second->score);
    }

    public function test_expired_exam_accepts_partial_answers_and_counts_missing_as_wrong(): void
    {
        $this->questions(5);
        $tests = app(PracticeTest::class);
        $attempt = $tests->start($this->student, $this->bank->id, 'exam');
        $attempt->update(['started_at' => now()->subMinutes(20)]);
        $partial = array_slice($this->answers($attempt->refresh()), 0, 2, true);

        $tests->submit($attempt, $partial);

        $attempt->refresh();
        $this->assertTrue($attempt->timed_out);
        $this->assertSame(2, $attempt->score);
        $this->assertFalse($attempt->passed);
        $this->assertSame(5, DB::table('test_answers')->where('test_attempt_id', $attempt->id)->count());
        $this->assertSame(3, DB::table('test_answers')->where('test_attempt_id', $attempt->id)->where('is_correct', false)->count());
        $this->assertNull($tests->secondsLeft($attempt));
    }

    public function test_incomplete_answers_before_the_deadline_are_rejected(): void
    {
        $this->questions(5);
        $tests = app(PracticeTest::class);
        $attempt = $tests->start($this->student, $this->bank->id, 'exam');

        $this->expectException(ValidationException::class);
        $tests->submit($attempt, array_slice($this->answers($attempt), 0, 2, true));
    }

    public function test_unpublished_questions_never_appear_in_any_mode(): void
    {
        $questions = $this->questions(6);
        foreach (array_slice($questions, 0, 3) as $q) {
            $q->update(['is_published' => false]);
        }
        $attempt = app(PracticeTest::class)->start($this->student, $this->bank->id, 'random');
        $ids = collect($attempt->question_snapshot)->pluck('id')->all();

        $this->assertCount(3, $ids);
        foreach (array_slice($questions, 0, 3) as $q) {
            $this->assertNotContains($q->id, $ids);
        }
    }

    public function test_practice_by_area_needs_an_area_and_only_uses_it_without_a_timer(): void
    {
        $this->questions(3, 'Znakovi');
        $this->questions(2, 'Raskrsnice');
        $tests = app(PracticeTest::class);

        $attempt = $tests->start($this->student, $this->bank->id, 'practice', 'Raskrsnice');

        $this->assertCount(2, $attempt->question_snapshot);
        $this->assertNull($attempt->time_limit_seconds);
        $this->assertNull($attempt->pass_percent);
        $this->assertSame(['Raskrsnice', 'Znakovi'], $tests->areas($this->bank));
        $this->expectException(ValidationException::class);
        $tests->start($this->student, $this->bank->id, 'practice');
    }

    public function test_random_mode_has_ten_questions_and_mistakes_mode_replays_wrong_answers(): void
    {
        $this->questions(12);
        $tests = app(PracticeTest::class);
        $random = $tests->start($this->student, $this->bank->id, 'random');
        $this->assertCount(10, $random->question_snapshot);

        $tests->submit($random, $this->answers($random, 4));
        $wrongIds = DB::table('test_answers')->where('test_attempt_id', $random->id)->where('is_correct', false)->pluck('question_id')->all();
        $this->assertCount(4, $wrongIds);

        $mistakes = $tests->start($this->student, $this->bank->id, 'mistakes');
        $this->assertEqualsCanonicalizing($wrongIds, collect($mistakes->question_snapshot)->pluck('id')->all());
    }

    public function test_mistakes_mode_without_mistakes_is_a_validation_error(): void
    {
        $this->questions(3);
        $this->expectException(ValidationException::class);
        app(PracticeTest::class)->start($this->student, $this->bank->id, 'mistakes');
    }

    public function test_progress_statistics_summarise_attempts_areas_and_open_mistakes(): void
    {
        $this->questions(4, 'Znakovi');
        $tests = app(PracticeTest::class);
        $a = $tests->start($this->student, $this->bank->id, 'exam');
        $tests->submit($a, $this->answers($a, 1));

        $stats = app(ProgressStats::class)->forStudent($this->student);

        $this->assertSame(1, $stats['attempts']);
        $this->assertSame(75, $stats['average']);
        $this->assertSame(75, $stats['best']);
        $this->assertSame(1, $stats['exams']);
        $this->assertSame(0, $stats['exams_passed']);
        $this->assertSame([75], $stats['trend']);
        $this->assertSame('Znakovi', $stats['areas'][0]['area']);
        $this->assertSame(75, $stats['areas'][0]['percent']);
        $this->assertSame(1, $stats['open_mistakes']);
    }

    public function test_portal_pages_flow_check_endpoint_and_explanations(): void
    {
        $this->questions(5);

        $this->as()->get('/student/testovi')->assertOk()->assertSee(__('training.modes.exam'))->assertSee(__('training.progress.empty'))
            ->assertDontSee('Izvor:');

        $this->as()->post('/student/testovi', ['bank' => $this->bank->id, 'mode' => 'random'])->assertRedirect();
        $attempt = TestAttempt::query()->where('mode', 'random')->firstOrFail();
        $page = $this->as()->get('/student/testovi/'.$attempt->id)->assertOk()->assertSee(__('training.check'));
        $this->assertStringNotContainsString('Objasnjenje', $page->getContent());

        $question = $attempt->question_snapshot[0];
        $right = collect($question['options'])->firstWhere('correct', true)['id'];
        $this->as()->postJson('/student/testovi/'.$attempt->id.'/provjera', ['question' => $question['id'], 'option' => $right])
            ->assertOk()->assertJsonPath('correct', true)->assertJsonPath('correct_option_id', $right);

        $this->as()->post('/student/testovi/'.$attempt->id, ['answers' => $this->answers($attempt)])->assertRedirect();
        $this->as()->get('/student/testovi/'.$attempt->id)->assertOk()->assertSee('Objasnjenje');

        $this->as()->post('/student/testovi', ['bank' => $this->bank->id, 'mode' => 'exam'])->assertRedirect();
        $exam = TestAttempt::query()->where('mode', 'exam')->firstOrFail();
        $examQuestion = $exam->question_snapshot[0];
        $this->as()->postJson('/student/testovi/'.$exam->id.'/provjera', ['question' => $examQuestion['id'], 'option' => $examQuestion['options'][0]['id']])->assertNotFound();
        $this->as()->get('/student/testovi/'.$exam->id)->assertOk()->assertSee('data-seconds', false);

        $this->as()->get('/student/testovi')->assertOk()->assertSee(__('training.progress.attempts'));
    }

    public function test_question_image_is_rendered_and_the_file_is_served_by_the_app(): void
    {
        $questions = $this->questions(5);
        $questions[0]->update(['image' => 'znak-stop.svg']);

        $this->as()->post('/student/testovi', ['bank' => $this->bank->id, 'mode' => 'exam'])->assertRedirect();
        $attempt = TestAttempt::query()->firstOrFail();
        $this->as()->get('/student/testovi/'.$attempt->id)->assertOk()->assertSee('img/questions/znak-stop.svg', false);
        $this->assertFileExists(public_path('img/questions/znak-stop.svg'));
    }

    public function test_another_student_cannot_open_or_check_my_attempt(): void
    {
        $this->questions(5);
        $attempt = app(PracticeTest::class)->start($this->student, $this->bank->id, 'random');
        [, , $other] = $this->student();

        $this->actingAs($other)->withSession(['active_organization_id' => $this->org->id])->get('/student/testovi/'.$attempt->id)->assertNotFound();
    }
}
