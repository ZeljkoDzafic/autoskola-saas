<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\PracticeTest;
use App\Domain\Training\QuestionExporter;
use App\Domain\Training\QuestionImporter;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\Student;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/** Opcije banke (zadano iskljucene): vise tacnih odgovora u pitanju i tezinsko bodovanje. */
final class MultiAnswerWeightedTest extends DatabaseTestCase
{
    use BuildsSchool;

    private Student $student;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school();
        [$this->student, , $this->user] = $this->student();
    }

    private function bank(bool $multi, bool $weighted): QuestionBank
    {
        return QuestionBank::create([
            'organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'Skola',
            'exam_question_count' => 5, 'exam_minutes' => 10, 'pass_percent' => 60, 'allow_multiple_correct' => $multi, 'weighted_scoring' => $weighted,
        ]);
    }

    /** @param list<bool> $correct */
    private function question(QuestionBank $bank, array $correct, int $points = 1, string $text = 'P'): Question
    {
        $q = Question::create([
            'organization_id' => $this->org->id, 'question_bank_id' => $bank->id, 'category' => 'B', 'area' => 'Znakovi', 'question_text' => $text,
            'correct_answer' => 'x', 'points' => $points,
        ]);
        foreach ($correct as $i => $is) {
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'O'.$i, 'is_correct' => $is, 'sort_order' => $i]);
        }

        return $q;
    }

    private function as()
    {
        return $this->actingAs($this->user)->withSession(['active_organization_id' => $this->org->id]);
    }

    /** @return array{id: string, options: list<array{id: string, correct: bool}>} */
    private function snap(TestAttempt $attempt, string $text): array
    {
        return collect($attempt->question_snapshot)->firstWhere('text', $text);
    }

    /** @return list<string> */
    private function ids(array $question, bool $correct): array
    {
        return collect($question['options'])->where('correct', $correct)->pluck('id')->values()->all();
    }

    public function test_defaults_are_off_and_multi_correct_questions_are_not_used_in_a_default_bank(): void
    {
        $bank = $this->bank(false, false);
        $this->assertFalse($bank->fresh()->allow_multiple_correct);
        $this->assertFalse($bank->fresh()->weighted_scoring);
        $this->question($bank, [true, false, false], text: 'single');
        $this->question($bank, [true, true, false], text: 'multi');

        $attempt = app(PracticeTest::class)->start($this->student, $bank->id, 'random');
        $this->assertSame(['single'], collect($attempt->question_snapshot)->pluck('text')->all());
    }

    public function test_multi_correct_question_needs_the_exact_set_and_scores_by_weight_when_enabled(): void
    {
        $bank = $this->bank(true, true);
        $this->question($bank, [true, true, false], points: 3, text: 'multi');
        $this->question($bank, [true, false, false], points: 1, text: 'single');
        $tests = app(PracticeTest::class);

        $attempt = $tests->start($this->student, $bank->id, 'exam');
        $multi = $this->snap($attempt, 'multi');
        $single = $this->snap($attempt, 'single');
        $this->assertTrue($multi['multiple']);
        $this->assertSame(3, $multi['points']);
        $this->assertFalse($single['multiple']);

        // Samo jedan od dva tacna odgovora = pogresno; weighted maksimum je 3 + 1.
        $partial = $tests->start($this->student, $bank->id, 'exam');
        $tests->submit($partial, [
            $multi['id'] => [$this->ids($this->snap($partial, 'multi'), true)[0]],
            $single['id'] => $this->ids($this->snap($partial, 'single'), true)[0],
        ]);
        $partial->refresh();
        $this->assertSame([1, 4, false], [$partial->score, $partial->max_score, $partial->passed]);

        $tests->submit($attempt, [$multi['id'] => $this->ids($multi, true), $single['id'] => $this->ids($single, true)[0]]);
        $attempt->refresh();
        $this->assertSame([4, 4, true], [$attempt->score, $attempt->max_score, $attempt->passed]);
        $stored = TestAnswer::query()->where('test_attempt_id', $attempt->id)->where('question_id', $multi['id'])->sole();
        $this->assertEqualsCanonicalizing($this->ids($multi, true), $stored->selected_option_ids);

        // Tacni + netacni odgovor je pogresan.
        $mixed = $tests->start($this->student, $bank->id, 'exam');
        $m = $this->snap($mixed, 'multi');
        $tests->submit($mixed, [$m['id'] => [...$this->ids($m, true), ...$this->ids($m, false)], $this->snap($mixed, 'single')['id'] => $this->ids($this->snap($mixed, 'single'), false)[0]]);
        $this->assertSame(0, $mixed->refresh()->score);
    }

    public function test_weighting_is_ignored_when_the_bank_option_is_off(): void
    {
        $bank = $this->bank(false, false);
        $this->question($bank, [true, false], points: 5, text: 'a');
        $this->question($bank, [true, false], points: 5, text: 'b');
        $tests = app(PracticeTest::class);
        $attempt = $tests->start($this->student, $bank->id, 'exam');
        $answers = [];
        foreach ($attempt->question_snapshot as $q) {
            $this->assertSame(1, $q['points']);
            $answers[$q['id']] = $this->ids($q, true)[0];
        }
        $tests->submit($attempt, $answers);
        $this->assertSame([2, 2], [$attempt->refresh()->score, $attempt->max_score]);
    }

    public function test_single_answer_question_rejects_several_options_and_unknown_options(): void
    {
        $bank = $this->bank(true, false);
        $this->question($bank, [true, false, false], text: 'single');
        $tests = app(PracticeTest::class);
        $attempt = $tests->start($this->student, $bank->id, 'practice', 'Znakovi');
        $q = $attempt->question_snapshot[0];

        $this->expectException(ValidationException::class);
        $tests->submit($attempt, [$q['id'] => [$q['options'][0]['id'], $q['options'][1]['id']]]);
    }

    public function test_portal_renders_checkboxes_checks_the_set_and_shows_the_answer_afterwards(): void
    {
        $bank = $this->bank(true, true);
        $this->question($bank, [true, true, false], points: 2, text: 'multi');
        $this->as()->post('/student/testovi', ['bank' => $bank->id, 'mode' => 'practice', 'area' => 'Znakovi'])->assertRedirect();
        $attempt = TestAttempt::query()->firstOrFail();
        $q = $attempt->question_snapshot[0];
        $right = $this->ids($q, true);

        $page = $this->as()->get('/student/testovi/'.$attempt->id)->assertOk()->assertSee('type="checkbox"', false)->assertSee(__('training.multiple_hint'));
        $this->assertStringNotContainsString('type="radio"', $page->getContent());

        $this->as()->postJson('/student/testovi/'.$attempt->id.'/provjera', ['question' => $q['id'], 'options' => [$right[0]]])
            ->assertOk()->assertJsonPath('correct', false)->assertJsonPath('correct_option_ids', $right);
        $this->as()->postJson('/student/testovi/'.$attempt->id.'/provjera', ['question' => $q['id'], 'options' => $right])
            ->assertOk()->assertJsonPath('correct', true);

        $this->as()->post('/student/testovi/'.$attempt->id, ['answers' => [$q['id'] => $right]])->assertRedirect();
        $this->as()->get('/student/testovi/'.$attempt->id)->assertOk()->assertSee('2 / 2')->assertSee(__('training.your_answer'));
        $this->assertSame(2, TestAttempt::query()->firstOrFail()->score);
    }

    public function test_import_and_export_round_trip_multiple_correct_and_points_only_when_allowed(): void
    {
        $csv = "area,question_text,explanation,option_a,option_b,option_c,option_d,correct,image,legal_review,points\nZnaci,Koja su tacna?,,A,B,C,,a,,false,1\nZnaci,Dva tacna?,,A,B,C,,\"a,c\",,false,3\n";
        $off = $this->bank(false, false);
        $this->assertSame([['line' => 3, 'key' => 'correct']], app(QuestionImporter::class)->import($off, $csv)['errors']);
        $this->assertSame(0, Question::query()->count());

        $on = $this->bank(true, true);
        $this->assertSame(2, app(QuestionImporter::class)->import($on, $csv)['imported']);
        $multi = Question::query()->where('question_text', 'Dva tacna?')->with('options')->sole();
        $this->assertSame(3, $multi->points);
        $this->assertSame(2, $multi->options->where('is_correct', true)->count());

        $rows = collect(app(QuestionExporter::class)->rows($on, true));
        $this->assertSame('a,c', $rows->firstWhere('question_text', 'Dva tacna?')['correct']);
        $this->assertSame(3, $rows->firstWhere('question_text', 'Dva tacna?')['points']);

        $bad = "area,question_text,explanation,option_a,option_b,option_c,option_d,correct,image,legal_review,points\nZnaci,P,,A,B,,,a,,false,9\nZnaci,P,,A,B,,,\"a,a\",,false,1\nZnaci,P,,A,B,,,\"a,d\",,false,1\n";
        $this->assertSame([['line' => 2, 'key' => 'points'], ['line' => 3, 'key' => 'correct'], ['line' => 4, 'key' => 'correct_empty']], app(QuestionImporter::class)->import($on, $bad)['errors']);
    }
}
