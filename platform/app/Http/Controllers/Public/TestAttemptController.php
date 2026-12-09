<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Training\PracticeTest;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\TestAttempt;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

final class TestAttemptController extends Controller
{
    public function start(Request $request, PracticeTest $tests)
    {
        $data = $request->validate(['question_bank_id' => ['required', 'uuid']]);
        $attempt = $tests->start($this->student($request), $data['question_bank_id']);

        return response()->json(['data' => [
            'attempt' => $attempt,
            'questions' => collect($attempt->question_snapshot)->map(fn (array $question): array => [
                'id' => $question['id'], 'category' => $question['category'], 'area' => $question['area'],
                'question_text' => $question['text'],
                'options' => collect($question['options'])->map(fn (array $option): array => [
                    'id' => $option['id'], 'question_id' => $question['id'],
                    'option_text' => $option['text'], 'sort_order' => $option['sort_order'],
                ]),
            ]),
        ]], 201);
    }

    public function answers(Request $request, string $testAttempt, PracticeTest $tests)
    {
        $student = $this->student($request);
        $attempt = TestAttempt::query()->where('organization_id', $student->organization_id)
            ->where('student_id', $student->id)->lockForUpdate()->findOrFail($testAttempt);
        $data = $request->validate([
            'answers' => ['required', 'array', 'max:20'],
            'answers.*.question_id' => ['required', 'uuid', 'distinct'],
            'answers.*.option_id' => ['required', 'uuid'],
        ]);

        $tests->submit($attempt, array_column($data['answers'], 'option_id', 'question_id'));

        return response()->json(['data' => [
            'attempt' => $attempt, 'score' => $attempt->score, 'max_score' => $attempt->max_score,
            'percentage' => $attempt->max_score > 0 ? round($attempt->score / $attempt->max_score * 100, 2) : 0,
        ]]);
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()->id)->firstOrFail();
    }
}
