<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Training\ExamReadiness;
use App\Domain\Training\PracticeTest;
use App\Domain\Training\ProgressStats;
use App\Domain\Training\SpacedRepetition;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PracticeTests
{
    public function index(Request $request, PracticeTest $tests, ProgressStats $progress, SpacedRepetition $review, ExamReadiness $readiness)
    {
        $student = $this->student($request);
        $banks = QuestionBank::query()->where('organization_id', $student->organization_id)->where('is_active', true)
            ->orderBy('category')->orderBy('name')->get();
        $attempts = TestAttempt::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereNotNull('question_snapshot')->latest('started_at')->limit(20)->get();

        $areas = $banks->mapWithKeys(fn (QuestionBank $bank): array => [$bank->id => $tests->areas($bank)])->all();
        $stats = $progress->forStudent($student);

        $reviewSummary = $review->summary($student);
        $readinessList = $readiness->forStudent($student);

        return view('student.practice-tests', compact('banks', 'attempts', 'areas', 'stats', 'reviewSummary', 'readinessList') + ['reminderOn' => $student->review_reminder_opt_in]);
    }

    public function start(Request $request, PracticeTest $tests)
    {
        $request->validate([
            'bank' => ['required', 'uuid'],
            'mode' => ['nullable', 'string', 'in:'.implode(',', PracticeTest::MODES)],
            'area' => ['nullable', 'string', 'max:255'],
        ]);
        $attempt = $tests->start(
            $this->student($request), $request->string('bank')->toString(),
            $request->filled('mode') ? $request->string('mode')->toString() : 'exam', $request->filled('area') ? $request->string('area')->toString() : null,
        );

        return to_route('student.tests.show', ['attempt' => $attempt->id], 303);
    }

    public function show(Request $request, string $attempt, PracticeTest $tests)
    {
        $test = $this->attempt($this->student($request), $attempt);
        $secondsLeft = $tests->secondsLeft($test);
        // pitanje => lista izabranih opcija (jedna ili vise)
        $answers = $test->status === 'completed'
            ? $test->answers()->where('organization_id', $test->organization_id)->get()
                ->mapWithKeys(fn ($answer): array => [$answer->question_id => $answer->selected_option_ids ?? ($answer->option_id !== null ? [$answer->option_id] : [])])
            : collect();

        return view('student.practice-attempt', compact('test', 'answers', 'secondsLeft'));
    }

    public function submit(Request $request, string $attempt, PracticeTest $tests)
    {
        $request->validate([
            'answers' => ['nullable', 'array', 'max:100'], 'answers.*' => ['required'], 'answers.*.*' => ['uuid'],
        ]);
        $test = $this->attempt($this->student($request), $attempt, lock: true);
        /** @var array<string, string|list<string>> $answers */
        $answers = $request->array('answers');
        $tests->submit($test, $answers);

        return to_route('student.tests.show', ['attempt' => $test->id], 303);
    }

    /** Provjera jednog odgovora u rezimima bez vremena (JSON); za ispit vraca 404 da tacan odgovor ostane skriven do predaje. */
    public function check(Request $request, string $attempt, PracticeTest $tests): JsonResponse
    {
        $request->validate([
            'question' => ['required', 'uuid'], 'option' => ['required_without:options', 'uuid'],
            'options' => ['required_without:option', 'array', 'min:1', 'max:4'], 'options.*' => ['uuid'],
        ]);
        /** @var list<string> $options */
        $options = $request->filled('options') ? array_values($request->array('options')) : [$request->string('option')->toString()];
        $result = $tests->check($this->attempt($this->student($request), $attempt), $request->string('question')->toString(), $options);
        abort_if($result === null, 404);

        return response()->json($result);
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function attempt(Student $student, string $attempt, bool $lock = false): TestAttempt
    {
        return TestAttempt::query()->where('organization_id', $student->organization_id)
            ->where('student_id', $student->id)->whereNotNull('question_snapshot')
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($attempt);
    }
}
