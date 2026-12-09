<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use Illuminate\Validation\ValidationException;

final class PracticeTest
{
    public function start(Student $student, string $bankId): TestAttempt
    {
        $organizationId = $student->organization_id;
        $bank = QuestionBank::query()->where('organization_id', $organizationId)
            ->where('is_active', true)->findOrFail($bankId);

        $questions = Question::query()->where('organization_id', $organizationId)
            ->where('question_bank_id', $bank->id)
            ->whereHas('options', fn ($query) => $query->where('organization_id', $organizationId), '>=', 2)
            ->whereHas('options', fn ($query) => $query->where('organization_id', $organizationId)->where('is_correct', true), '=', 1)
            ->with(['options' => fn ($query) => $query->where('organization_id', $organizationId)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('id')->limit(20)->get()
            ->filter(fn (Question $question): bool => $question->options->count() >= 2
                && $question->options->where('is_correct', true)->count() === 1)
            ->map(fn (Question $question): array => [
                'id' => $question->id,
                'text' => $question->question_text,
                'area' => $question->area,
                'category' => $question->category,
                'explanation' => $question->explanation,
                'options' => $question->options->map(fn ($option): array => [
                    'id' => $option->id, 'text' => $option->option_text, 'correct' => $option->is_correct, 'sort_order' => $option->sort_order,
                ])->all(),
            ])->values()->all();

        if ($questions === []) {
            throw ValidationException::withMessages(['bank' => __('training.no_questions')]);
        }

        return TestAttempt::create([
            'organization_id' => $organizationId, 'student_id' => $student->id,
            'question_bank_id' => $bank->id, 'status' => 'in_progress', 'started_at' => now(),
            'question_snapshot' => $questions,
        ]);
    }

    public function submit(TestAttempt $attempt, array $answers): void
    {
        if ($attempt->status === 'completed') {
            return;
        }
        abort_unless($attempt->status === 'in_progress' && $attempt->question_snapshot !== null, 409);

        $questions = collect($attempt->question_snapshot)->keyBy('id');
        if (count($answers) !== $questions->count()) {
            throw ValidationException::withMessages(['answers' => __('training.complete_answers')]);
        }

        $score = 0;
        $records = [];
        foreach ($answers as $questionId => $optionId) {
            $question = $questions->get($questionId);
            $option = $question === null ? null : collect($question['options'])->firstWhere('id', $optionId);
            if ($option === null) {
                throw ValidationException::withMessages(['answers' => __('training.invalid_answer')]);
            }

            $score += (int) $option['correct'];
            $records[] = [
                'organization_id' => $attempt->organization_id, 'test_attempt_id' => $attempt->id,
                'question_id' => $questionId, 'option_id' => $optionId, 'is_correct' => $option['correct'],
            ];
        }

        foreach ($records as $record) {
            TestAnswer::create($record);
        }

        $attempt->update(['status' => 'completed', 'score' => $score, 'max_score' => $questions->count(), 'finished_at' => now()]);
    }
}
