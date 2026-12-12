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
        $data = $request->validate([
            'question_bank_id' => ['required', 'uuid'],
            'mode' => ['nullable', 'string', 'in:'.implode(',', PracticeTest::MODES)],
            'area' => ['nullable', 'string', 'max:255'],
        ]);
        $attempt = $tests->start($this->student($request), $data['question_bank_id'], is_string($data['mode'] ?? null) ? $data['mode'] : 'exam', is_string($data['area'] ?? null) ? $data['area'] : null);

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
            'answers.*.option_id' => ['required_without:answers.*.option_ids', 'uuid'],
            'answers.*.option_ids' => ['required_without:answers.*.option_id', 'array', 'min:1', 'max:4'],
            'answers.*.option_ids.*' => ['uuid'],
        ]);

        /** @var array<string, string|list<string>> $given */
        $given = [];
        foreach ($request->array('answers') as $answer) {
            if (is_array($answer) && is_string($answer['question_id'] ?? null)) {
                $given[$answer['question_id']] = is_array($answer['option_ids'] ?? null) ? array_values(array_filter($answer['option_ids'], is_string(...))) : (string) ($answer['option_id'] ?? '');
            }
        }
        $tests->submit($attempt, $given);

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
