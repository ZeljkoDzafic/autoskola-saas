<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Domain\Learning\ProgressTracker;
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
 *  - mistakes: pitanja na kojima je polaznik ranije pogrijesio;
 *  - due ("Za danas"): pitanja kojima je dosao rok razmaknutog ponavljanja (SpacedRepetition), najstarija prva.
 * Pitanja koja su skinuta iz objave (is_published = false) se nikad ne koriste.
 */
final class PracticeTest
{
    public const array MODES = ['exam', 'practice', 'random', 'mistakes', 'due'];

    public const int RANDOM_COUNT = 10;

    public const int MISTAKES_MAX = 20;

    public const int PRACTICE_MAX = 50;

    /** Sekunde tolerancije na predaju poslije isteka vremena (mreza, sat uredjaja). */
    public const int GRACE_SECONDS = 30;

    public function __construct(private readonly SpacedRepetition $review, private readonly ProgressTracker $learning) {}

    public function start(Student $student, string $bankId, string $mode = 'exam', ?string $area = null): TestAttempt
    {
        abort_unless(in_array($mode, self::MODES, true), 422);
        $organizationId = $student->organization_id;
        $bank = QuestionBank::query()->where('organization_id', $organizationId)
            ->where('is_active', true)->findOrFail($bankId);

        $query = $this->usable($bank);
        $dueIds = [];
        $limit = match ($mode) {
            'exam' => $bank->exam_question_count,
            'random' => self::RANDOM_COUNT,
            'mistakes' => self::MISTAKES_MAX,
            'due' => SpacedRepetition::dueMax(),
            default => self::PRACTICE_MAX,
        };

        if ($mode === 'practice') {
            $area = $area !== null ? trim($area) : '';
            if ($area === '') {
                throw ValidationException::withMessages(['area' => __('training.area_required')]);
            }
            $query->where('area', $area)->orderBy('id');
        } elseif ($mode === 'due') {
            $this->review->backfill($student);
            $dueIds = $this->review->dueQuestionIds($student);
            $query->whereIn('questions.id', $dueIds === [] ? ['00000000-0000-0000-0000-000000000000'] : $dueIds);
            $area = null;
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

        $picked = $query->limit($limit)->get();
        if ($mode === 'due') {
            $order = array_flip($dueIds);
            $picked = $picked->sortBy(fn (Question $question): int => $order[$question->id] ?? PHP_INT_MAX)->values();
        }
        $questions = $picked
            ->filter(fn (Question $question): bool => $this->eligible($question, $bank))
            ->map(fn (Question $question): array => $this->snapshotRow($question, $bank))
            ->values()->all();

        if ($questions === []) {
            throw ValidationException::withMessages(['bank' => __(match ($mode) {
                'mistakes' => 'training.no_mistakes', 'due' => 'training.nothing_due', default => 'training.no_questions'
            })]);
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
            if ($this->eligible($question, $bank)) {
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
     * Pitanje s vise tacnih odgovora je tacno samo ako je izabran tacno skup tacnih opcija.
     *
     * @param  string|list<string>  $optionIds
     * @return array{correct: bool, correct_option_id: string, correct_option_ids: list<string>, explanation: ?string}|null
     */
    public function check(TestAttempt $attempt, string $questionId, string|array $optionIds): ?array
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
            $chosen = $this->selection($question, $optionIds);
            $correct = $this->correctIds($question);
            if ($chosen === null || $correct === []) {
                return null;
            }

            return [
                'correct' => $this->sameSet($chosen, $correct), 'correct_option_id' => $correct[0], 'correct_option_ids' => $correct,
                'explanation' => $question['explanation'],
            ];
        }

        return null;
    }

    /**
     * @param  array<array-key, string|list<string>>  $answers  pitanje => izabrana opcija (ili lista opcija za pitanje s vise tacnih odgovora)
     */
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
        foreach ($answers as $questionId => $given) {
            /** @var array{id: string, points?: int, options: list<array{id: string, correct: bool}>}|null $question */
            $question = $questions->get($questionId);
            $chosen = $question === null ? null : $this->selection($question, $given);
            if ($question === null || $chosen === null) {
                throw ValidationException::withMessages(['answers' => __('training.invalid_answer')]);
            }

            $isCorrect = $this->sameSet($chosen, $this->correctIds($question));
            $score += $isCorrect ? (int) ($question['points'] ?? 1) : 0;
            $records[$questionId] = [
                'organization_id' => $attempt->organization_id, 'test_attempt_id' => $attempt->id,
                'question_id' => $questionId, 'option_id' => $chosen[0], 'is_correct' => $isCorrect,
                'selected_option_ids' => count($chosen) > 1 ? $chosen : null,
            ];
        }
        // Neodgovorena pitanja (istekao rok) se biljeze kao pogresna, da ulaze u rezim "greske".
        foreach ($questions->keys() as $questionId) {
            $records[$questionId] ??= [
                'organization_id' => $attempt->organization_id, 'test_attempt_id' => $attempt->id,
                'question_id' => $questionId, 'option_id' => null, 'is_correct' => false, 'selected_option_ids' => null,
            ];
        }

        foreach ($records as $record) {
            TestAnswer::create($record);
        }

        $max = 0;
        foreach ($questions as $question) {
            $max += (int) ($question['points'] ?? 1);
        }
        /** @var array<string, bool> $results */
        $results = array_map(static fn (array $record): bool => (bool) $record['is_correct'], $records);
        $this->review->record($attempt->organization_id, $attempt->student_id, $results);
        $attempt->update([
            'status' => 'completed', 'score' => $score, 'max_score' => $max, 'finished_at' => now(), 'timed_out' => $timedOut,
            'passed' => $attempt->pass_percent !== null ? $score * 100 >= $attempt->pass_percent * $max : null,
        ]);
        $this->learning->recordQuiz($attempt);
    }

    /**
     * Red snimka pitanja u pokusaju (tekst, opcije i bodovi u trenutku pocetka). Koristi i kviz teme (LessonQuiz).
     *
     * @return array<string, mixed>
     */
    public function snapshotRow(Question $question, QuestionBank $bank): array
    {
        return [
            'id' => $question->id,
            'text' => $question->question_text,
            'area' => $question->area,
            'category' => $question->category,
            'explanation' => $question->explanation,
            'image' => $question->image,
            'points' => $bank->weighted_scoring ? max(1, $question->points) : 1,
            'multiple' => $question->options->where('is_correct', true)->count() > 1,
            'options' => $question->options->map(fn ($option): array => [
                'id' => $option->id, 'text' => $option->option_text, 'correct' => $option->is_correct, 'sort_order' => $option->sort_order,
            ])->all(),
        ];
    }

    /** Pitanje ulazi u test ako ima bar dvije opcije i tacno jednu tacnu (ili vise tacnih kad banka to dozvoljava). */
    public function eligible(Question $question, QuestionBank $bank): bool
    {
        $correct = $question->options->where('is_correct', true)->count();

        return $question->options->count() >= 2 && ($bank->allow_multiple_correct ? $correct >= 1 : $correct === 1);
    }

    /**
     * Izabrane opcije pitanja kao lista id-eva; null ako je odgovor neispravan (nepoznata opcija, prazno, duplikat ili vise opcija za pitanje s jednim tacnim).
     *
     * @param  array{options: list<array{id: string, correct: bool}>}  $question
     * @return list<string>|null
     */
    private function selection(array $question, mixed $given): ?array
    {
        $ids = is_array($given) ? array_values($given) : [$given];
        $known = array_column($question['options'], 'id');
        if ($ids === [] || count($ids) !== count(array_unique($ids, SORT_REGULAR))) {
            return null;
        }
        $list = [];
        foreach ($ids as $id) {
            if (! is_string($id) || ! in_array($id, $known, true)) {
                return null;
            }
            $list[] = $id;
        }
        if (count($list) > 1 && count($this->correctIds($question)) < 2) {
            return null;
        }

        return $list;
    }

    /**
     * @param  array{options: list<array{id: string, correct: bool}>}  $question
     * @return list<string>
     */
    private function correctIds(array $question): array
    {
        $ids = [];
        foreach ($question['options'] as $option) {
            if ($option['correct']) {
                $ids[] = $option['id'];
            }
        }

        return $ids;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function sameSet(array $a, array $b): bool
    {
        sort($a);
        sort($b);

        return $a === $b;
    }

    /** @return Builder<Question> */
    private function usable(QuestionBank $bank): Builder
    {
        $organizationId = $bank->organization_id;

        return Question::query()->where('questions.organization_id', $organizationId)
            ->where('question_bank_id', $bank->id)->where('is_published', true)
            ->whereHas('options', fn ($query) => $query->where('organization_id', $organizationId), '>=', 2)
            ->whereHas('options', fn ($query) => $query->where('organization_id', $organizationId)->where('is_correct', true), $bank->allow_multiple_correct ? '>=' : '=', 1)
            ->with(['options' => fn ($query) => $query->where('organization_id', $organizationId)->orderBy('sort_order')->orderBy('id')]);
    }
}
