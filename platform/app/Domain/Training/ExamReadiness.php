<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\QuestionBank;
use App\Models\Student;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Indikator spremnosti za TEORIJSKI ispit: jednostavna, objasnjiva heuristika (nije model, ne obecava prolaz).
 *
 * Tri uslova, svaki sa vlastitom granicom iz config/training.php (readiness):
 *  1. prosjek zadnjih `attempts_considered` ispitnih pokusaja (rezim exam) >= prag banke + `margin_points`;
 *  2. nijedna oblast sa bar `min_area_answers` odgovora nije ispod `min_area_percent` tacnih;
 *  3. pokrivenost: polaznik je vidio bar `min_coverage_percent` objavljenih pitanja banke.
 *
 * Ishod: "ready" (sva tri), "almost" (neispunjeno najvise `almost_max_unmet`), "practice" (vise), "insufficient" (manje od `min_attempts`
 * ispitnih pokusaja ili banka bez pitanja: o spremnosti se ne govori). Ishod uvijek nosi razloge po uslovu; pragovi su polazne
 * vrijednosti koje skola treba kalibrisati prema stvarnoj prolaznosti. Procjena na osnovu vjezbi, ne garancija ispita.
 */
final class ExamReadiness
{
    /**
     * @return array{
     *   bank_id: string, bank: string, level: 'ready'|'almost'|'practice'|'insufficient', attempts: int, needed_attempts: int,
     *   criteria: list<array{key: string, met: bool|null, value: int|null, target: int, detail: string|null}>
     * }
     */
    public function forBank(Student $student, QuestionBank $bank): array
    {
        $cfg = (array) config('training.readiness', []);
        $considered = max(1, (int) ($cfg['attempts_considered'] ?? 5));
        $minAttempts = max(1, (int) ($cfg['min_attempts'] ?? 3));
        $margin = (int) ($cfg['margin_points'] ?? 5);
        $minArea = (int) ($cfg['min_area_percent'] ?? 70);
        $minAreaAnswers = max(1, (int) ($cfg['min_area_answers'] ?? 5));
        $minCoverage = (int) ($cfg['min_coverage_percent'] ?? 80);
        $almostMax = max(0, (int) ($cfg['almost_max_unmet'] ?? 1));
        $org = $student->organization_id;

        $percents = DB::table('test_attempts')->where('organization_id', $org)->where('student_id', $student->id)->where('question_bank_id', $bank->id)
            ->where('status', 'completed')->where('mode', 'exam')->where('max_score', '>', 0)->orderByDesc('finished_at')->limit($considered)
            ->get(['score', 'max_score'])->map(fn (object $a): float => Cast::int($a->score) / max(1, Cast::int($a->max_score)) * 100);
        $attempts = $percents->count();
        $average = $attempts === 0 ? null : (int) round((float) $percents->avg());
        $target = (int) $bank->pass_percent + $margin;

        $answers = DB::table('test_answers')->join('test_attempts', 'test_attempts.id', '=', 'test_answers.test_attempt_id')
            ->join('questions', 'questions.id', '=', 'test_answers.question_id')
            ->where('test_answers.organization_id', $org)->where('test_attempts.organization_id', $org)->where('questions.organization_id', $org)
            ->where('test_attempts.student_id', $student->id)->where('test_attempts.question_bank_id', $bank->id)->where('questions.is_published', true)
            ->get(['questions.id as question_id', 'questions.area', 'test_answers.is_correct']);

        $weakest = null;
        $weakestArea = null;
        foreach ($answers->groupBy('area') as $area => $rows) {
            if ($rows->count() < $minAreaAnswers) {
                continue;
            }
            $percent = (int) round($rows->where('is_correct', true)->count() / $rows->count() * 100);
            if ($weakest === null || $percent < $weakest) {
                $weakest = $percent;
                $weakestArea = (string) $area;
            }
        }

        $published = DB::table('questions')->where('organization_id', $org)->where('question_bank_id', $bank->id)->where('is_published', true)->count();
        $seen = $answers->pluck('question_id')->unique()->count();
        $coverage = $published === 0 ? null : (int) round($seen / $published * 100);

        $criteria = [
            ['key' => 'average', 'met' => $average === null ? null : $average >= $target, 'value' => $average, 'target' => $target, 'detail' => null],
            ['key' => 'areas', 'met' => $weakest === null ? null : $weakest >= $minArea, 'value' => $weakest, 'target' => $minArea, 'detail' => $weakestArea],
            ['key' => 'coverage', 'met' => $coverage === null ? null : $coverage >= $minCoverage, 'value' => $coverage, 'target' => $minCoverage, 'detail' => null],
        ];

        $level = match (true) {
            $published === 0 || $attempts < $minAttempts => 'insufficient',
            default => $this->level($criteria, $almostMax),
        };

        return ['bank_id' => $bank->id, 'bank' => $bank->name, 'level' => $level, 'attempts' => $attempts, 'needed_attempts' => $minAttempts, 'criteria' => $criteria];
    }

    /**
     * Spremnost po aktivnim bankama polaznika; ako ima aktivne upise, samo banke njihovih kategorija (inace sve aktivne banke).
     *
     * @return list<array{bank_id: string, bank: string, level: 'ready'|'almost'|'practice'|'insufficient', attempts: int, needed_attempts: int, criteria: list<array{key: string, met: bool|null, value: int|null, target: int, detail: string|null}>}>
     */
    public function forStudent(Student $student): array
    {
        $org = $student->organization_id;
        $categories = DB::table('enrollments')->where('organization_id', $org)->where('student_id', $student->id)->where('status', 'active')->pluck('category')->all();
        $banks = QuestionBank::query()->where('organization_id', $org)->where('is_active', true)
            ->when($categories !== [], fn ($query) => $query->whereIn('category', $categories))->orderBy('category')->orderBy('name')->get();

        return $banks->map(fn (QuestionBank $bank): array => $this->forBank($student, $bank))->values()->all();
    }

    /** Najslabiji ishod po bankama (za jednu oznaku uz polaznika); null kad nema banke. */
    public function overall(Student $student): ?string
    {
        $order = ['insufficient' => 0, 'practice' => 1, 'almost' => 2, 'ready' => 3];
        $levels = array_column($this->forStudent($student), 'level');
        if ($levels === []) {
            return null;
        }
        usort($levels, static fn (string $a, string $b): int => $order[$a] <=> $order[$b]);

        return $levels[0];
    }

    /** @param list<array{key: string, met: bool|null, value: int|null, target: int, detail: string|null}> $criteria */
    private function level(array $criteria, int $almostMax): string
    {
        $unmet = count(array_filter($criteria, static fn (array $c): bool => $c['met'] === false));
        // Uslov bez podataka (npr. oblast sa premalo odgovora) se ne racuna kao ispunjen: spremnost se ne tvrdi.
        $unknown = count(array_filter($criteria, static fn (array $c): bool => $c['met'] === null));

        return match (true) {
            $unmet === 0 && $unknown === 0 => 'ready',
            $unmet + $unknown <= $almostMax => 'almost',
            default => 'practice',
        };
    }
}
