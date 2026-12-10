<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Prolaznost (polozeni / (polozeni + nepolozeni)) po vrsti ispita (teorija/voznja), kategoriji, instruktoru i mjesecu,
 * te izostanci. Samo ispiti sa statusom passed/failed ulaze u prolaznost; otkazani i izostali se broje odvojeno.
 */
final class PassRateReport
{
    /**
     * @return array{
     *   total: array{passed: int, failed: int, rate: float|null},
     *   by_type: list<array{key: string, passed: int, failed: int, rate: float|null}>,
     *   by_category: list<array{key: string, passed: int, failed: int, rate: float|null}>,
     *   by_instructor: list<array{key: string, label: string, passed: int, failed: int, rate: float|null}>,
     *   trend: list<array{key: string, passed: int, failed: int, rate: float|null}>,
     *   no_shows: array{exams: int, lessons: int, theory: int}
     * }
     */
    public function build(string $organizationId, CarbonImmutable $from, CarbonImmutable $to, ?string $instructorId = null): array
    {
        $until = $to->addDay()->startOfDay();
        $start = $from->startOfDay();

        $rows = DB::table('exams')
            ->join('enrollments', fn ($j) => $j->on('enrollments.id', '=', 'exams.enrollment_id')->on('enrollments.organization_id', '=', 'exams.organization_id'))
            ->leftJoin('instructors', 'instructors.id', '=', 'exams.instructor_id')
            ->where('exams.organization_id', $organizationId)->whereIn('exams.exam_status', ['passed', 'failed'])
            ->whereRaw('coalesce(exams.taken_at, exams.scheduled_at) >= ? AND coalesce(exams.taken_at, exams.scheduled_at) < ?', [$start, $until])
            ->when($instructorId !== null, fn ($q) => $q->where('exams.instructor_id', $instructorId))
            ->selectRaw("exams.exam_type, enrollments.category, exams.instructor_id, coalesce(instructors.display_name, '') as instructor_name,
                to_char(coalesce(exams.taken_at, exams.scheduled_at) AT TIME ZONE ?, 'YYYY-MM') as month, exams.exam_status, count(*) as total", [config('app.timezone')])
            ->groupBy('exams.exam_type', 'enrollments.category', 'exams.instructor_id', 'instructors.display_name', 'month', 'exams.exam_status')
            ->get();

        $buckets = ['type' => [], 'category' => [], 'instructor' => [], 'month' => []];
        $total = ['passed' => 0, 'failed' => 0];
        foreach ($rows as $row) {
            $status = $row->exam_status;
            $n = (int) $row->total;
            $total[$status] += $n;
            foreach ([['type', $row->exam_type, $row->exam_type], ['category', $row->category, $row->category], ['instructor', (string) ($row->instructor_id ?? '-'), $row->instructor_name], ['month', $row->month, $row->month]] as [$dim, $key, $label]) {
                $buckets[$dim][$key] ??= ['label' => $label, 'passed' => 0, 'failed' => 0];
                $buckets[$dim][$key][$status] += $n;
            }
        }

        $shape = function (array $bucket, bool $withLabel = false): array {
            ksort($bucket);
            $out = [];
            foreach ($bucket as $key => $v) {
                $item = ['key' => (string) $key, 'passed' => $v['passed'], 'failed' => $v['failed'], 'rate' => self::rate($v['passed'], $v['failed'])];
                if ($withLabel) {
                    $item['label'] = (string) $v['label'];
                }
                $out[] = $item;
            }

            return $out;
        };

        return [
            'total' => $total + ['rate' => self::rate($total['passed'], $total['failed'])],
            'by_type' => $shape($buckets['type']),
            'by_category' => $shape($buckets['category']),
            'by_instructor' => $shape($buckets['instructor'], true),
            'trend' => $shape($buckets['month']),
            'no_shows' => $this->noShows($organizationId, $start, $until, $instructorId),
        ];
    }

    /** @return array{exams: int, lessons: int, theory: int} */
    private function noShows(string $organizationId, CarbonImmutable $start, CarbonImmutable $until, ?string $instructorId): array
    {
        $exams = DB::table('exams')->where('organization_id', $organizationId)->where('exam_status', 'no_show')
            ->whereRaw('coalesce(taken_at, scheduled_at) >= ? AND coalesce(taken_at, scheduled_at) < ?', [$start, $until])
            ->when($instructorId !== null, fn ($q) => $q->where('instructor_id', $instructorId))->count();
        $lessons = DB::table('lessons')->where('organization_id', $organizationId)
            ->where(fn ($q) => $q->where('lesson_status', 'no_show')->orWhere('attendance_status', 'absent'))
            ->where('starts_at', '>=', $start)->where('starts_at', '<', $until)
            ->when($instructorId !== null, fn ($q) => $q->where('instructor_id', $instructorId))->count();
        $theory = DB::table('theory_class_attendees')
            ->join('theory_classes', 'theory_classes.id', '=', 'theory_class_attendees.theory_class_id')
            ->where('theory_class_attendees.organization_id', $organizationId)->where('theory_class_attendees.attendance_status', 'absent')
            ->where('theory_classes.starts_at', '>=', $start)->where('theory_classes.starts_at', '<', $until)
            ->when($instructorId !== null, fn ($q) => $q->where('theory_classes.instructor_id', $instructorId))->count();

        return ['exams' => $exams, 'lessons' => $lessons, 'theory' => $theory];
    }

    public static function rate(int $passed, int $failed): ?float
    {
        $all = $passed + $failed;

        return $all === 0 ? null : round($passed / $all * 100, 1);
    }
}
