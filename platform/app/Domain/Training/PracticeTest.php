<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Probni teorijski test u cetiri rezima:
 *  - exam: nasumicna pitanja iz banke, mjerenje vremena i prag prolaska (postavke banke);
 *  - practice: vjezba po oblasti (bez vremena, provjera odgovora pitanje po pitanje);
 *  - random: 10 nasumicnih pitanja;
 *  - mistakes: pitanja na kojima je polaznik ranije pogrijesio.
 * Pitanja koja su skinuta iz objave (is_published = false) se nikad ne koriste.
 */
final class PracticeTest
{
    public const array MODES = ['exam', 'practice', 'random', 'mistakes'];

    public const int RANDOM_COUNT = 10;

    public const int MISTAKES_MAX = 20;

    public const int PRACTICE_MAX = 50;

    /** Sekunde tolerancije na predaju poslije isteka vremena (mreza, sat uredjaja). */
    public const int GRACE_SECONDS = 30;

    public function start(Student $student, string $bankId, string $mode = 'exam', ?string $area = null): TestAttempt
    {
        abort_unless(in_array($mode, self::MODES, true), 422);
        $organizationId = $student->organization_id;
        $bank = QuestionBank::query()->where('organization_id', $organizationId)
            ->where('is_active', true)->findOrFail($bankId);

        $query = $this->usable($bank);
        $limit = match ($mode) {
            'exam' => $bank->exam_question_count,
            'random' => self::RANDOM_COUNT,
            'mistakes' => self::MISTAKES_MAX,
            default => self::PRACTICE_MAX,
        };

        if ($mode === 'practice') {
            $area = $area !== null ? trim($area) : '';
            if ($area === '') {
                throw ValidationException::withMessages(['area' => __('training.area_required')]);
            }
            $query->where('area', $area)->orderBy('id');
        } elseif ($mode === 'mistakes') {
            $wrong = DB::table('test_answers')->join('test_attempts', 'test_attempts.id', '=', 'test_answers.test_attempt_id')
                ->where('test_answers.organization_id', $organizationId)->where('test_attempts.organization_id', $organizationId)
                ->where('test_attempts.student_id', $student->id)->where('test_answers.is_correct', false)
                ->distinct()->pluck('test_answers.question_id')->all();
            $query->whereIn('questions.id', $wrong === [] ? ['00000000-0000-0000-0000-000000000000'] : $wrong)->inRandomOrder();
            $area = null;
        } else {
            $query->inRandomOrder();
            $area = null;
        }

        $questions = $query->limit($limit)->get()
            ->filter(fn (Question $question): bool => $question->options->count() >= 2
                && $question->options->where('is_correct', true)->count() === 1)
            ->map(fn (Question $question): array => [
                'id' => $question->id,
                'text' => $question->question_text,
                'area' => $question->area,
                'category' => $question->category,
                'explanation' => $question->explanation,
                'image' => $question->image,
                'options' => $question->options->map(fn ($option): array => [
                    'id' => $option->id, 'text' => $option->option_text, 'correct' => $option->is_correct, 'sort_order' => $option->sort_order,
                ])->all(),
            ])->values()->all();

        if ($questions === []) {
            throw ValidationException::withMessages(['bank' => __($mode === 'mistakes' ? 'training.no_mistakes' : 'training.no_questions')]);
        }

        return TestAttempt::create([
            'organization_id' => $organizationId, 'student_id' => $student->id,
            'question_bank_id' => $bank->id, 'status' => 'in_progress', 'started_at' => now(),
            'question_snapshot' => $questions, 'mode' => $mode, 'area_filter' => $area,
            'time_limit_seconds' => $mode === 'exam' ? $bank->exam_minutes * 60 : null,
            'pass_percent' => $mode === 'exam' ? $bank->pass_percent : null,
        ]);
    }

    /**
     * Oblasti banke koje imaju bar jedno upotrebljivo pitanje (za izbor oblasti u rezimu vjezbe).
     *
     * @return list<string>
     */
    public function areas(QuestionBank $bank): array
    {
        $areas = [];
        foreach ($this->usable($bank)->get() as $question) {
            if ($question->options->count() >= 2 && $question->options->where('is_correct', true)->count() === 1) {
                $areas[$question->area] = true;
            }
        }
        $list = array_map('strval', array_keys($areas));
        sort($list);

        return $list;
    }

    /** Preostalo vrijeme u sekundama (null = bez vremena). */
    public function secondsLeft(TestAttempt $attempt): ?int
    {
        if ($attempt->time_limit_seconds === null || $attempt->status !== 'in_progress') {
            return null;
        }

        return max(0, (int) now()->diffInSeconds($attempt->started_at->addSeconds($attempt->time_limit_seconds), false));
    }

    /**
     * Provjera jednog odgovora (rezimi bez vremena). Ne mijenja pokusaj; za ispit vraca null da se tacan odgovor ne otkriva prije predaje.
     *
     * @return array{correct: bool, correct_option_id: string, explanation: ?string}|null
     */
    public function check(TestAttempt $attempt, string $questionId, string $optionId): ?array
    {
        if ($attempt->mode === 'exam' || $attempt->status !== 'in_progress') {
            return null;
        }
        /** @var list<array{id: string, explanation: ?string, options: list<array{id: string, correct: bool}>}> $snapshot */
        $snapshot = $attempt->question_snapshot ?? [];
        foreach ($snapshot as $question) {
            if ($question['id'] !== $questionId) {
                continue;
            }
            $chosen = null;
            $correct = null;
            foreach ($question['options'] as $option) {
                $chosen = $option['id'] === $optionId ? $option : $chosen;
                $correct = $option['correct'] ? $option : $correct;
            }
            if ($chosen === null || $correct === null) {
                return null;
            }

            return ['correct' => $chosen['correct'], 'correct_option_id' => $correct['id'], 'explanation' => $question['explanation']];
        }

        return null;
    }

    public function submit(TestAttempt $attempt, array $answers): void
    {
        if ($attempt->status === 'completed') {
            return;
        }
        abort_unless($attempt->status === 'in_progress' && $attempt->question_snapshot !== null, 409);

        $questions = collect($attempt->question_snapshot)->keyBy('id');
        $timedOut = $attempt->time_limit_seconds !== null
            && now()->greaterThan($attempt->started_at->addSeconds($attempt->time_limit_seconds + self::GRACE_SECONDS));
        if (! $timedOut && count($answers) !== $questions->count()) {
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
            $records[$questionId] = [
                'organization_id' => $attempt->organization_id, 'test_attempt_id' => $attempt->id,
                'question_id' => $questionId, 'option_id' => $optionId, 'is_correct' => $option['correct'],
            ];
        }
        // Neodgovorena pitanja (istekao rok) se biljeze kao pogresna, da ulaze u rezim "greske".
        foreach ($questions->keys() as $questionId) {
            $records[$questionId] ??= [
                'organization_id' => $attempt->organization_id, 'test_attempt_id' => $attempt->id,
                'question_id' => $questionId, 'option_id' => null, 'is_correct' => false,
            ];
        }

        foreach ($records as $record) {
            TestAnswer::create($record);
        }

        $max = $questions->count();
        $attempt->update([
            'status' => 'completed', 'score' => $score, 'max_score' => $max, 'finished_at' => now(), 'timed_out' => $timedOut,
            'passed' => $attempt->pass_percent !== null ? $score * 100 >= $attempt->pass_percent * $max : null,
        ]);
    }

    /** @return Builder<Question> */
    private function usable(QuestionBank $bank): Builder
    {
        $organizationId = $bank->organization_id;

        return Question::query()->where('questions.organization_id', $organizationId)
            ->where('question_bank_id', $bank->id)->where('is_published', true)
            ->whereHas('options', fn ($query) => $query->where('organization_id', $organizationId), '>=', 2)
            ->whereHas('options', fn ($query) => $query->where('organization_id', $organizationId)->where('is_correct', true), '=', 1)
            ->with(['options' => fn ($query) => $query->where('organization_id', $organizationId)->orderBy('sort_order')->orderBy('id')]);
    }
}
