<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Razmaknuto ponavljanje pogresnih pitanja (Leitner kutije), namjerno jednostavno:
 *
 *  - Pitanje ulazi u raspored tek kad polaznik pogrijesi (tacno rijesena nova pitanja se ne prate).
 *  - Pogresan odgovor: pitanje ide u kutiju 1 i dospijeva za `wrong_due_days` (zadano 1 dan).
 *  - Tacan odgovor: pitanje ide u sljedecu kutiju; kutija N dospijeva za `intervals[N-1]` dana (zadano 1, 3, 7, 14, 30).
 *  - "Savladano" je pitanje u kutiji `mastered_box` ili vecoj (zadano 4: tri uzastopna tacna odgovora s razmacima).
 *  - Rezim "Za danas" nudi pitanja kojima je rok dosao (najvise `due_max_questions`, najstarije prvo).
 *
 * Radi i s malom bankom: nema minimalnog broja pitanja. Stanje se azurira samo pri predaji testa (submit), da se odgovor ne broji dvaput.
 * Sve granice su u config/training.php (review). Poziva se unutar tenant konteksta (RLS).
 */
final class SpacedRepetition
{
    /** @return list<int> */
    public static function intervals(): array
    {
        $intervals = array_values(array_filter(array_map('intval', (array) config('training.review.intervals', [1, 3, 7, 14, 30])), static fn (int $d): bool => $d >= 0));

        return $intervals === [] ? [1] : array_slice($intervals, 0, 10);
    }

    public static function masteredBox(): int
    {
        return max(1, min(count(self::intervals()), (int) config('training.review.mastered_box', 4)));
    }

    public static function dueMax(): int
    {
        return max(1, (int) config('training.review.due_max_questions', 20));
    }

    /** Nova kutija i rok poslije odgovora (cista funkcija, objasnjena u klasi). @return array{box: int, due_on: CarbonImmutable} */
    public static function next(?int $box, bool $correct, CarbonImmutable $today): array
    {
        $intervals = self::intervals();
        if (! $correct) {
            return ['box' => 1, 'due_on' => $today->addDays(max(0, (int) config('training.review.wrong_due_days', 1)))];
        }
        $new = min(count($intervals), ($box ?? 1) + 1);

        return ['box' => $new, 'due_on' => $today->addDays($intervals[$new - 1])];
    }

    /**
     * Biljezi rezultate jednog predatog testa.
     *
     * @param  array<string, bool>  $results  pitanje => tacno
     */
    public function record(string $organizationId, string $studentId, array $results, ?CarbonImmutable $now = null): void
    {
        if ($results === []) {
            return;
        }
        $now ??= CarbonImmutable::now();
        $today = $now->setTimezone((string) config('app.timezone'))->startOfDay();
        $existing = DB::table('student_question_state')->where('organization_id', $organizationId)->where('student_id', $studentId)
            ->whereIn('question_id', array_keys($results))->get()->keyBy('question_id');

        foreach ($results as $questionId => $correct) {
            $row = $existing->get($questionId);
            if ($row === null && $correct) {
                continue; // pitanje na kojem polaznik nije grijesio se ne prati
            }
            $next = self::next($row === null ? null : (int) $row->box, $correct, $today);
            DB::table('student_question_state')->upsert([[
                'organization_id' => $organizationId, 'student_id' => $studentId, 'question_id' => $questionId,
                'box' => $next['box'], 'due_on' => $next['due_on']->toDateString(),
                'times_correct' => (int) ($row->times_correct ?? 0) + ($correct ? 1 : 0), 'times_wrong' => (int) ($row->times_wrong ?? 0) + ($correct ? 0 : 1),
                'last_correct' => $correct, 'last_answered_at' => $now,
            ]], ['organization_id', 'student_id', 'question_id'], ['box', 'due_on', 'times_correct', 'times_wrong', 'last_correct', 'last_answered_at']);
        }
    }

    /**
     * Prvi put: pitanja na kojima je zadnji odgovor polaznika bio pogresan (istorija prije uvodjenja rasporeda) ulaze u kutiju 1 uz rok danas.
     * Idempotentno (postojeci redovi se ne diraju).
     */
    public function backfill(Student $student, ?CarbonImmutable $now = null): void
    {
        $now ??= CarbonImmutable::now();
        DB::statement('INSERT INTO student_question_state (organization_id, student_id, question_id, box, due_on, times_correct, times_wrong, last_correct, last_answered_at)
            SELECT ?, ?, last.question_id, 1, ?::date, 0, 1, false, last.answered_at FROM (
                SELECT DISTINCT ON (ta.question_id) ta.question_id, ta.is_correct, coalesce(t.finished_at, t.started_at) AS answered_at
                FROM test_answers ta JOIN test_attempts t ON t.id = ta.test_attempt_id AND t.organization_id = ta.organization_id
                WHERE ta.organization_id = ? AND t.organization_id = ? AND t.student_id = ? AND t.status = \'completed\'
                ORDER BY ta.question_id, coalesce(t.finished_at, t.started_at) DESC
            ) last WHERE last.is_correct = false AND EXISTS (SELECT 1 FROM questions q WHERE q.id = last.question_id AND q.organization_id = ? AND q.is_published)
            ON CONFLICT (organization_id, student_id, question_id) DO NOTHING', [
            $student->organization_id, $student->id, $now->setTimezone((string) config('app.timezone'))->toDateString(),
            $student->organization_id, $student->organization_id, $student->id, $student->organization_id,
        ]);
    }

    /**
     * Pitanja kojima je rok dosao, najstarija prva.
     *
     * @return list<string> id-evi pitanja
     */
    public function dueQuestionIds(Student $student, ?CarbonImmutable $now = null, ?int $limit = null): array
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone((string) config('app.timezone'))->startOfDay();

        /** @var list<string> $ids */
        $ids = DB::table('student_question_state')->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('due_on', '<=', $today->toDateString())->orderBy('due_on')->orderBy('box')->orderBy('question_id')
            ->limit($limit ?? self::dueMax())->pluck('question_id')->map(fn ($id): string => (string) $id)->all();

        return $ids;
    }

    /** @return array{tracked: int, mastered: int, due: int} pratena pitanja, savladana ("savladano X od Y") i ona koja su danas na redu */
    public function summary(Student $student, ?CarbonImmutable $now = null): array
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone((string) config('app.timezone'))->startOfDay();
        if (! DB::table('student_question_state')->where('organization_id', $student->organization_id)->where('student_id', $student->id)->exists()) {
            $this->backfill($student, $now);
        }
        $base = fn () => DB::table('student_question_state')->join('questions', 'questions.id', '=', 'student_question_state.question_id')
            ->where('student_question_state.organization_id', $student->organization_id)->where('questions.organization_id', $student->organization_id)
            ->where('questions.is_published', true)->where('student_question_state.student_id', $student->id);

        return [
            'tracked' => $base()->count(),
            'mastered' => $base()->where('student_question_state.box', '>=', self::masteredBox())->count(),
            'due' => $base()->where('student_question_state.due_on', '<=', $today->toDateString())->count(),
        ];
    }
}
