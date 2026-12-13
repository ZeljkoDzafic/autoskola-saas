<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Domain\Learning\LearningCatalog;
use App\Domain\Learning\LearningScope;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorScenario;
use App\Models\Student;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Pregled rada polaznika na simulatoru: sazetak, kretanje bodova kroz vrijeme, najcesci prekrsaji, preporuke i napredak dodjela.
 * Transparentno i objasnjivo: brojevi iz sesija, bez modela i bez obecanja prolaza ispita. Vrijedi samo za sesije polaznika u njegovoj skoli.
 */
final class SimulatorInsights
{
    public function __construct(private readonly LearningCatalog $catalog) {}

    /**
     * @return array{
     *   sessions: int, passed: int, minutes: int, pass_rate: int|null, last_at: string|null,
     *   trend: list<array{at: string, points: int, passed: bool, source: string, scenario: string}>,
     *   top_violations: list<array{type: string, count: int, share: int}>
     * }
     */
    public function summary(Student $student, int $trendLimit = 30): array
    {
        $org = $student->organization_id;
        $base = fn () => DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $student->id);

        $total = (int) $base()->count();
        $passed = (int) $base()->where('passed', true)->count();
        $seconds = (int) $base()->sum('duration_s');
        $lastAt = $base()->max('started_at');

        $trend = $base()->orderByDesc('started_at')->limit($trendLimit)->get(['started_at', 'points', 'passed', 'source', 'scenario_key']);
        $trendRows = $trend->reverse()->values()->map(fn (object $r): array => [
            'at' => Cast::str($r->started_at), 'points' => Cast::int($r->points), 'passed' => (bool) $r->passed, 'source' => Cast::str($r->source), 'scenario' => Cast::str($r->scenario_key),
        ])->all();

        $counts = DB::table('simulator_violations')->join('simulator_sessions', 'simulator_sessions.id', '=', 'simulator_violations.session_id')
            ->where('simulator_violations.organization_id', $org)->where('simulator_sessions.organization_id', $org)->where('simulator_sessions.student_id', $student->id)
            ->groupBy('simulator_violations.type')->selectRaw('simulator_violations.type as type, count(*) as c')->orderByDesc('c')->orderBy('type')->limit(5)->get();
        $sum = max(1, Cast::int($counts->sum('c')));

        return [
            'sessions' => $total, 'passed' => $passed, 'minutes' => (int) ceil($seconds / 60), 'pass_rate' => $total === 0 ? null : (int) round($passed / $total * 100),
            'last_at' => is_string($lastAt) ? $lastAt : null, 'trend' => array_values($trendRows),
            'top_violations' => array_values($counts->map(fn (object $r): array => ['type' => Cast::str($r->type), 'count' => Cast::int($r->c), 'share' => (int) round(Cast::int($r->c) / $sum * 100)])->all()),
        ];
    }

    /**
     * Preporuke po temi iz zadnjih sesija: tema se preporucuje kad ima bar `min_count` prekrsaja u zadnjih `window` sesija.
     * Uz temu ide prvi aktivan scenarij iste kategorije (ako postoji); `lesson` je tema modula za ucenje (po slugu iz pravila skupa pravila ili iz `simulator.violation_lessons`) kad postoji i objavljena je za polaznika, inace null.
     *
     * @return list<array{topic: string, count: int, scenario: array{id: string, title: string}|null, lesson: array{id: string, slug: string, title: string}|null}>
     */
    public function recommendations(Student $student): array
    {
        $org = $student->organization_id;
        $cfg = (array) config('simulator.recommendation', []);
        $window = max(1, Cast::int($cfg['window'] ?? 10));
        $minCount = max(1, Cast::int($cfg['min_count'] ?? 3));

        $ids = DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $student->id)->orderByDesc('started_at')->limit($window)->pluck('id')->all();
        if ($ids === []) {
            return [];
        }
        $byType = DB::table('simulator_violations')->where('organization_id', $org)->whereIn('session_id', $ids)->groupBy('type')->selectRaw('type, count(*) as c')->pluck('c', 'type');

        $out = [];
        $lessons = $this->visibleLessons($student);
        foreach ((array) config('simulator.violation_topics', []) as $topic => $types) {
            $count = 0;
            $perType = [];
            foreach ((array) $types as $type) {
                $n = Cast::int($byType[$type] ?? 0);
                $count += $n;
                $perType[Cast::str($type)] = $n;
            }
            if ($count >= $minCount) {
                arsort($perType);
                $scenario = SimulatorScenario::query()->where('organization_id', $org)->where('is_active', true)->where('category', (string) $topic)->orderBy('difficulty')->first();
                $out[] = ['topic' => (string) $topic, 'count' => $count, 'scenario' => $scenario === null ? null : ['id' => $scenario->key, 'title' => $scenario->title], 'lesson' => $this->lessonFor(array_keys($perType), $lessons, $org)];
            }
        }
        usort($out, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return $out;
    }

    /**
     * Objavljene teme vidljive polaznikovim kategorijama po slugu (prvo tema skole, pa globalni paket).
     *
     * @return array<string, array{id: string, slug: string, title: string}>
     */
    private function visibleLessons(Student $student): array
    {
        $courseIds = $this->catalog->courses($student)->pluck('id');
        if ($courseIds->isEmpty()) {
            return [];
        }
        $out = [];
        foreach (LearningScope::publishedLessons()->whereIn('course_id', $courseIds)->reorder()->orderByRaw('organization_id IS NULL')->get() as $lesson) {
            $out[$lesson->slug] ??= ['id' => $lesson->id, 'slug' => $lesson->slug, 'title' => $lesson->title];
        }

        return $out;
    }

    /**
     * Prvi tip prekrsaja (od najcescieg) kojem je poznata tema: slug iz pravila aktivnog scenarija skole ima prednost pred `simulator.violation_lessons`.
     *
     * @param  list<string>  $types
     * @param  array<string, array{id: string, slug: string, title: string}>  $lessons
     * @return array{id: string, slug: string, title: string}|null
     */
    private function lessonFor(array $types, array $lessons, string $organizationId): ?array
    {
        if ($lessons === []) {
            return null;
        }
        $rules = SimulatorScenario::query()->where('organization_id', $organizationId)->where('is_active', true)->orderBy('difficulty')->pluck('violation_rules');
        $map = (array) config('simulator.violation_lessons', []);
        foreach ($types as $type) {
            $slugs = [];
            foreach ($rules as $set) {
                $rule = is_array($set) ? ($set[$type] ?? null) : null;
                if (is_array($rule) && is_string($rule['lesson'] ?? null)) {
                    $slugs[] = $rule['lesson'];
                }
            }
            if (isset($map[$type]) && is_string($map[$type])) {
                $slugs[] = $map[$type];
            }
            foreach ($slugs as $slug) {
                if (isset($lessons[$slug])) {
                    return $lessons[$slug];
                }
            }
        }

        return null;
    }

    /**
     * Aktivne dodjele polaznika sa napretkom (broj polozenih sesija tog scenarija od trenutka dodjele).
     *
     * @return list<array{assignment: SimulatorAssignment, scenario: SimulatorScenario, passes: int, completed: bool}>
     */
    public function assignments(Student $student): array
    {
        $org = $student->organization_id;
        $rows = [];
        foreach (SimulatorAssignment::query()->where('organization_id', $org)->where('student_id', $student->id)->where('status', 'active')->with('scenario')->orderBy('created_at')->get() as $assignment) {
            $passes = (int) DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $student->id)
                ->where('scenario_id', $assignment->scenario_id)->where('passed', true)->where('received_at', '>=', $assignment->created_at)->count();
            $rows[] = ['assignment' => $assignment, 'scenario' => $assignment->scenario, 'passes' => $passes, 'completed' => $passes >= $assignment->required_passes];
        }

        return $rows;
    }

    /**
     * Skracena slika za dashboard spremnosti: broj sesija, polaznost zadnjih 5, najcesci prekrsaj.
     *
     * @return array{sessions: int, recent_pass_rate: int|null, top_violation: string|null}
     */
    public function readinessSnapshot(Student $student): array
    {
        $org = $student->organization_id;
        $recent = DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $student->id)->orderByDesc('started_at')->limit(5)->pluck('passed');
        $top = $this->summary($student, 1)['top_violations'][0]['type'] ?? null;

        return [
            'sessions' => (int) DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $student->id)->count(),
            'recent_pass_rate' => $recent->isEmpty() ? null : (int) round($recent->filter()->count() / $recent->count() * 100),
            'top_violation' => $top,
        ];
    }
}
