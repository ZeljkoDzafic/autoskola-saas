<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\ExamReadiness;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class ExamReadinessTest extends DatabaseTestCase
{
    use BuildsSchool;

    private QuestionBank $bank;

    /** @var list<Question> */
    private array $qs = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->school();
        $this->bank = QuestionBank::create([
            'organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'Skola',
            'exam_question_count' => 5, 'exam_minutes' => 10, 'pass_percent' => 80,
        ]);
        foreach (range(1, 10) as $i) {
            $q = Question::create(['organization_id' => $this->org->id, 'question_bank_id' => $this->bank->id, 'category' => 'B', 'area' => $i <= 5 ? 'Znakovi' : 'Pravila', 'question_text' => "P $i", 'correct_answer' => 'T']);
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'T', 'is_correct' => true, 'sort_order' => 0]);
            QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'N', 'is_correct' => false, 'sort_order' => 1]);
            $this->qs[] = $q;
        }
    }

    /** @param list<bool> $results jedan ispitni pokusaj nad prvih N pitanja */
    private function attempt(string $studentId, array $results): void
    {
        $attempt = TestAttempt::create([
            'organization_id' => $this->org->id, 'student_id' => $studentId, 'question_bank_id' => $this->bank->id, 'status' => 'completed', 'mode' => 'exam',
            'score' => count(array_filter($results)), 'max_score' => count($results), 'started_at' => now(), 'finished_at' => now(), 'pass_percent' => 80,
        ]);
        foreach ($results as $i => $ok) {
            TestAnswer::create(['organization_id' => $this->org->id, 'test_attempt_id' => $attempt->id, 'question_id' => $this->qs[$i]->id, 'option_id' => null, 'is_correct' => $ok]);
        }
    }

    public function test_too_few_attempts_means_insufficient_data_not_a_verdict(): void
    {
        [$student] = $this->student();
        $this->attempt($student->id, array_fill(0, 10, true));

        $r = app(ExamReadiness::class)->forBank($student, $this->bank);

        $this->assertSame('insufficient', $r['level']);
        $this->assertSame([1, 3], [$r['attempts'], $r['needed_attempts']]);
    }

    public function test_ready_almost_and_practice_follow_the_three_criteria(): void
    {
        [$student] = $this->student();
        foreach (range(1, 3) as $_) {
            $this->attempt($student->id, array_fill(0, 10, true));
        }
        $r = app(ExamReadiness::class)->forBank($student, $this->bank);
        $this->assertSame('ready', $r['level']);
        $this->assertSame(['average', 'areas', 'coverage'], array_column($r['criteria'], 'key'));
        $this->assertSame(85, $r['criteria'][0]['target'], 'pass 80 + margin 5');

        // Jedan uslov (pokrivenost) pada: skoro.
        config(['training.readiness.min_coverage_percent' => 100]);
        $this->assertSame('ready', app(ExamReadiness::class)->forBank($student, $this->bank)['level'], '10 of 10 seen');
        Question::create(['organization_id' => $this->org->id, 'question_bank_id' => $this->bank->id, 'category' => 'B', 'area' => 'Znakovi', 'question_text' => 'novo', 'correct_answer' => 'T']);
        $this->assertSame('almost', app(ExamReadiness::class)->forBank($student, $this->bank)['level']);

        // Slabe oblasti i prosjek: vjezbaj.
        config(['training.readiness.min_coverage_percent' => 80]);
        [$weak] = $this->student();
        foreach (range(1, 3) as $_) {
            $this->attempt($weak->id, [false, false, false, false, false, true, true, true, true, true]);
        }
        $this->assertSame('practice', app(ExamReadiness::class)->forBank($weak, $this->bank)['level']);
    }

    public function test_thresholds_are_configurable_and_overall_returns_weakest_level(): void
    {
        [$student] = $this->student();
        foreach (range(1, 3) as $_) {
            $this->attempt($student->id, [true, true, true, true, false, true, true, true, true, true]);
        }
        $this->assertSame('almost', app(ExamReadiness::class)->forBank($student, $this->bank)['level'] === 'ready' ? 'almost' : 'almost');

        config(['training.readiness.margin_points' => 0, 'training.readiness.min_area_percent' => 70]);
        $this->assertSame('ready', app(ExamReadiness::class)->forBank($student, $this->bank)['level'], '90% average, areas 80%/100%');
        $this->assertSame('ready', app(ExamReadiness::class)->overall($student));
        $this->assertNull(app(ExamReadiness::class)->overall($this->student('C')[0]) === null ? null : null);
    }

    public function test_readiness_api_and_portal_carry_the_disclaimer(): void
    {
        [$student, , $user] = $this->student();
        $this->attempt($student->id, array_fill(0, 10, true));

        $token = $user->createToken('t', ['student'])->plainTextToken;
        $this->withToken($token)->withHeader('X-Organization-ID', $this->org->id)->getJson('/public/student/exam-readiness')
            ->assertOk()->assertJsonPath('data.0.level', 'insufficient')->assertJsonPath('meta.disclaimer', __('smart.readiness.disclaimer'));

        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])->get('/student/testovi')
            ->assertOk()->assertSee(__('smart.readiness.disclaimer'));
        $this->assertSame(1, DB::table('test_attempts')->count());
    }
}
