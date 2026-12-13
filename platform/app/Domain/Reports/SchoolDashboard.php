<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Skolski dashboard: prolaznost, slabe oblasti (cijela skola), najtezja pitanja, polaznici sa slabom aktivnoscu i popunjenost termina.
 * Sve je agregat unutar jedne skole i sluzi osoblju za planiranje; nikakva automatska odluka o polazniku (npr. odbijanje ispita) se ne donosi.
 * Pragovi (period, minimalan broj odgovora, dani neaktivnosti) su u config/training.php (dashboard); ispod praga uzorka se ne prikazuje procenat.
 * Svi upiti nose organization_id.
 */
final class SchoolDashboard
{
    public function __construct(private readonly PassRateReport $passRates) {}

    /**
     * @return array{
     *   period_days: int,
     *   pass_rate: array{passed: int, failed: int, rate: float|null},
     *   weak_areas: list<array{area: string, answered: int, correct: int, percent: int, students: int}>,
     *   hard_questions: list<array{id: string, text: string, area: string, answered: int, wrong_percent: int}>,
     *   inactive: list<array{student_id: string, name: string, last_activity: string|null, days: int|null, exam_on: string|null}>,
     *   declining: list<array{student_id: string, name: string, recent: int, previous: int}>,
     *   occupancy: array{capacity_minutes: int, booked_minutes: int, percent: int|null, days: int, by_instructor: list<array{name: string, capacity_minutes: int, booked_minutes: int, percent: int|null}>}
     * }
     */
    public function build(string $organizationId, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $cfg = (array) config('training.dashboard', []);
        $period = max(1, Cast::int($cfg['period_days'] ?? 90));
        $since = $today->subDays($period)->startOfDay();

        return [
            'period_days' => $period,
            'pass_rate' => $this->passRates->build($organizationId, $since, $today)['total'],
            'weak_areas' => $this->weakAreas($organizationId, $since, max(1, Cast::int($cfg['min_area_answers'] ?? 20)), max(1, Cast::int($cfg['list_limit'] ?? 10))),
            'hard_questions' => $this->hardQuestions($organizationId, $since, max(1, Cast::int($cfg['min_question_answers'] ?? 10)), max(1, Cast::int($cfg['list_limit'] ?? 10))),
            'inactive' => $this->inactive($organizationId, $today, max(1, Cast::int($cfg['inactive_days'] ?? 14)), max(1, Cast::int($cfg['exam_horizon_days'] ?? 30)), max(1, Cast::int($cfg['list_limit'] ?? 10)) * 3),
            'declining' => $this->declining($organizationId, max(1, Cast::int($cfg['trend_drop_points'] ?? 10)), max(1, Cast::int($cfg['list_limit'] ?? 10)) * 3),
            'occupancy' => $this->occupancy($organizationId, $today, max(1, Cast::int($cfg['occupancy_days'] ?? 14))),
        ];
    }

    /**
     * Polaznici u riziku (bez vjezbe 14+ dana ili sa padom rezultata) za obavijest instruktoru; isti pragovi kao dashboard.
     *
     * @return array{inactive: list<array{student_id: string, name: string, last_activity: string|null, days: int|null, exam_on: string|null}>, declining: list<array{student_id: string, name: string, recent: int, previous: int}>}
     */
    public function atRisk(string $organizationId, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $cfg = (array) config('training.dashboard', []);

        return [
            'inactive' => $this->inactive($organizationId, $today, max(1, Cast::int($cfg['inactive_days'] ?? 14)), max(1, Cast::int($cfg['exam_horizon_days'] ?? 30)), 500),
            'declining' => $this->declining($organizationId, max(1, Cast::int($cfg['trend_drop_points'] ?? 10)), 500),
        ];
    }

    /** @return list<array{area: string, answered: int, correct: int, percent: int, students: int}> */
    private function weakAreas(string $org, CarbonImmutable $since, int $minAnswers, int $limit): array
    {
        $rows = DB::table('test_answers')
            ->join('test_attempts', fn (JoinClause $j) => $j->on('test_attempts.id', '=', 'test_answers.test_attempt_id')->on('test_attempts.organization_id', '=', 'test_answers.organization_id'))
            ->join('questions', fn (JoinClause $j) => $j->on('questions.id', '=', 'test_answers.question_id')->on('questions.organization_id', '=', 'test_answers.organization_id'))
            ->where('test_answers.organization_id', $org)->where('test_attempts.organization_id', $org)->where('questions.organization_id', $org)
            ->where('test_attempts.finished_at', '>=', $since)->groupBy('questions.area')
            ->havingRaw('count(*) >= ?', [$minAnswers])
            ->selectRaw('questions.area as area, count(*) as answered, sum(case when test_answers.is_correct then 1 else 0 end) as correct, count(distinct test_attempts.student_id) as students')
            ->get()->map(fn (object $r): array => [
                'area' => Cast::str($r->area), 'answered' => Cast::int($r->answered), 'correct' => Cast::int($r->correct),
                'percent' => (int) round(Cast::int($r->correct) / max(1, Cast::int($r->answered)) * 100), 'students' => Cast::int($r->students),
            ])->sortBy('percent')->take($limit)->all();

        return array_values($rows);
    }

    /** @return list<array{id: string, text: string, area: string, answered: int, wrong_percent: int}> */
    private function hardQuestions(string $org, CarbonImmutable $since, int $minAnswers, int $limit): array
    {
        $rows = DB::table('test_answers')
            ->join('test_attempts', fn (JoinClause $j) => $j->on('test_attempts.id', '=', 'test_answers.test_attempt_id')->on('test_attempts.organization_id', '=', 'test_answers.organization_id'))
            ->join('questions', fn (JoinClause $j) => $j->on('questions.id', '=', 'test_answers.question_id')->on('questions.organization_id', '=', 'test_answers.organization_id'))
            ->where('test_answers.organization_id', $org)->where('test_attempts.organization_id', $org)->where('questions.organization_id', $org)
            ->where('test_attempts.finished_at', '>=', $since)->groupBy('questions.id', 'questions.question_text', 'questions.area')
            ->havingRaw('count(*) >= ?', [$minAnswers])
            ->selectRaw('questions.id as id, questions.question_text as text, questions.area as area, count(*) as answered, sum(case when test_answers.is_correct then 0 else 1 end) as wrong')
            ->get()->map(fn (object $r): array => [
                'id' => Cast::str($r->id), 'text' => mb_substr(Cast::str($r->text), 0, 140), 'area' => Cast::str($r->area), 'answered' => Cast::int($r->answered),
                'wrong_percent' => (int) round(Cast::int($r->wrong) / max(1, Cast::int($r->answered)) * 100),
            ])->sortByDesc('wrong_percent')->take($limit)->all();

        return array_values($rows);
    }

    /**
     * Polaznici sa aktivnim upisom i nalogom bez pokusaja testa `$days` ili vise dana; uz najblizi zakazani ispit unutar horizonta (ako ga ima).
     *
     * @return list<array{student_id: string, name: string, last_activity: string|null, days: int|null, exam_on: string|null}>
     */
    private function inactive(string $org, CarbonImmutable $today, int $days, int $horizon, int $limit): array
    {
        $cutoff = $today->subDays($days)->startOfDay();
        $rows = DB::table('students')
            ->whereExists(fn (Builder $q) => $q->selectRaw('1')->from('enrollments')->whereColumn('enrollments.student_id', 'students.id')->where('enrollments.organization_id', $org)->where('enrollments.status', 'active'))
            ->where('students.organization_id', $org)->whereNotNull('students.user_id')
            ->selectRaw("students.id, trim(students.first_name || ' ' || students.last_name) as name,
                (select max(coalesce(t.finished_at, t.started_at)) from test_attempts t where t.organization_id = ? and t.student_id = students.id) as last_activity,
                (select min(e.scheduled_at) from exams e where e.organization_id = ? and e.student_id = students.id and e.exam_status = 'scheduled' and e.exam_type = 'theory' and e.scheduled_at >= ? and e.scheduled_at < ?) as exam_at", [
                $org, $org, $today->startOfDay(), $today->addDays($horizon + 1)->startOfDay(),
            ])->get();

        $out = [];
        foreach ($rows as $row) {
            $last = $row->last_activity === null ? null : CarbonImmutable::parse(Cast::str($row->last_activity));
            if ($last !== null && $last->gte($cutoff)) {
                continue;
            }
            $out[] = [
                'student_id' => Cast::str($row->id), 'name' => Cast::str($row->name),
                'last_activity' => $last?->toDateString(), 'days' => $last === null ? null : (int) $last->startOfDay()->diffInDays($today),
                'exam_on' => $row->exam_at === null ? null : CarbonImmutable::parse(Cast::str($row->exam_at))->toDateString(),
            ];
        }
        // Prvo oni kojima je ispit blizu, zatim najduza neaktivnost.
        usort($out, static fn (array $a, array $b): int => [$a['exam_on'] === null ? 1 : 0, $a['exam_on'] ?? '', -($a['days'] ?? PHP_INT_MAX)] <=> [$b['exam_on'] === null ? 1 : 0, $b['exam_on'] ?? '', -($b['days'] ?? PHP_INT_MAX)]);

        return array_slice($out, 0, $limit);
    }

    /**
     * Pad trenda: prosjek zadnja 3 zavrsena pokusaja nizi za najmanje `$drop` poena od prethodna 3 (treba bar 6 pokusaja).
     *
     * @return list<array{student_id: string, name: string, recent: int, previous: int}>
     */
    private function declining(string $org, int $drop, int $limit): array
    {
        $attempts = DB::table('test_attempts')->join('students', fn (JoinClause $j) => $j->on('students.id', '=', 'test_attempts.student_id')->on('students.organization_id', '=', 'test_attempts.organization_id'))
            ->where('test_attempts.organization_id', $org)->where('test_attempts.status', 'completed')->where('test_attempts.max_score', '>', 0)
            ->orderByDesc('test_attempts.finished_at')->limit(5000)
            ->get(['test_attempts.student_id', 'test_attempts.score', 'test_attempts.max_score', DB::raw("trim(students.first_name || ' ' || students.last_name) as name")]);

        $out = [];
        foreach ($attempts->groupBy('student_id') as $studentId => $rows) {
            if ($rows->count() < 6) {
                continue;
            }
            $percents = $rows->take(6)->map(fn (object $a): float => Cast::int($a->score) / max(1, Cast::int($a->max_score)) * 100)->values();
            $recent = (int) round((float) $percents->take(3)->avg());
            $previous = (int) round((float) $percents->slice(3, 3)->avg());
            if ($previous - $recent >= $drop) {
                $out[] = ['student_id' => (string) $studentId, 'name' => Cast::str($rows->first()?->name), 'recent' => $recent, 'previous' => $previous];
            }
        }
        usort($out, static fn (array $a, array $b): int => ($b['previous'] - $b['recent']) <=> ($a['previous'] - $a['recent']));

        return array_slice($out, 0, $limit);
    }

    /**
     * Popunjenost termina vozila u narednih `$days` dana: zakazani termini naspram sedmicne dostupnosti aktivnih instruktora.
     *
     * @return array{capacity_minutes: int, booked_minutes: int, percent: int|null, days: int, by_instructor: list<array{name: string, capacity_minutes: int, booked_minutes: int, percent: int|null}>}
     */
    private function occupancy(string $org, CarbonImmutable $today, int $days): array
    {
        $windows = DB::table('instructor_availabilities')->join('instructors', 'instructors.id', '=', 'instructor_availabilities.instructor_id')
            ->where('instructor_availabilities.organization_id', $org)->where('instructors.organization_id', $org)->where('instructors.status', 'active')
            ->get(['instructor_availabilities.instructor_id', 'instructors.display_name', 'instructor_availabilities.weekday', 'instructor_availabilities.starts_time', 'instructor_availabilities.ends_time']);

        /** @var array<string, array{name: string, capacity_minutes: int, booked_minutes: int}> $perInstructor */
        $perInstructor = [];
        foreach ($windows as $window) {
            $minutes = (int) ((strtotime('1970-01-01 '.Cast::str($window->ends_time)) - strtotime('1970-01-01 '.Cast::str($window->starts_time))) / 60);
            $occurrences = 0;
            for ($i = 0; $i < $days; $i++) {
                if ($today->addDays($i)->dayOfWeekIso === Cast::int($window->weekday)) {
                    $occurrences++;
                }
            }
            $id = Cast::str($window->instructor_id);
            $row = $perInstructor[$id] ?? ['name' => Cast::str($window->display_name), 'capacity_minutes' => 0, 'booked_minutes' => 0];
            $row['capacity_minutes'] += $minutes * $occurrences;
            $perInstructor[$id] = $row;
        }

        $booked = DB::table('lessons')->where('organization_id', $org)->whereIn('lesson_status', ['scheduled', 'in_progress', 'completed'])
            ->where('starts_at', '>=', $today->startOfDay())->where('starts_at', '<', $today->addDays($days)->startOfDay())
            ->groupBy('instructor_id')->selectRaw('instructor_id, sum(ceil(extract(epoch from ends_at - starts_at) / 60)) as minutes')->pluck('minutes', 'instructor_id');
        foreach ($perInstructor as $id => $row) {
            $perInstructor[$id]['booked_minutes'] = Cast::int($booked[$id] ?? 0);
        }

        $percent = static fn (int $booked, int $capacity): ?int => $capacity > 0 ? (int) min(100, round($booked / $capacity * 100)) : null;
        $capacity = array_sum(array_column($perInstructor, 'capacity_minutes'));
        $bookedTotal = array_sum(array_column($perInstructor, 'booked_minutes'));
        $list = array_values(array_map(fn (array $r): array => $r + ['percent' => $percent($r['booked_minutes'], $r['capacity_minutes'])], $perInstructor));
        usort($list, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return ['capacity_minutes' => $capacity, 'booked_minutes' => $bookedTotal, 'percent' => $percent($bookedTotal, $capacity), 'days' => $days, 'by_instructor' => $list];
    }
}
