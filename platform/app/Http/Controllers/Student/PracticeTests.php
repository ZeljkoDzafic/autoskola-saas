<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Training\PracticeTest;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

final class PracticeTests
{
    public function index(Request $request)
    {
        $student = $this->student($request);
        $banks = QuestionBank::query()->where('organization_id', $student->organization_id)->where('is_active', true)
            ->orderBy('category')->orderBy('name')->get();
        $attempts = TestAttempt::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereNotNull('question_snapshot')->latest('started_at')->limit(20)->get();

        return view('student.practice-tests', compact('banks', 'attempts'));
    }

    public function start(Request $request, PracticeTest $tests)
    {
        $data = $request->validate(['bank' => ['required', 'uuid']]);
        $attempt = $tests->start($this->student($request), $data['bank']);

        return to_route('student.tests.show', ['attempt' => $attempt->id], 303);
    }

    public function show(Request $request, string $attempt)
    {
        $test = $this->attempt($this->student($request), $attempt);
        $answers = $test->status === 'completed'
            ? $test->answers()->where('organization_id', $test->organization_id)->pluck('option_id', 'question_id') : collect();

        return view('student.practice-attempt', compact('test', 'answers'));
    }

    public function submit(Request $request, string $attempt, PracticeTest $tests)
    {
        $data = $request->validate(['answers' => ['required', 'array', 'max:20'], 'answers.*' => ['required', 'uuid']]);
        $test = $this->attempt($this->student($request), $attempt, lock: true);
        $tests->submit($test, $data['answers']);

        return to_route('student.tests.show', ['attempt' => $test->id], 303);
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
