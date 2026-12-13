<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Mail\InstructorRiskNotice;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Obavijest instruktoru o njegovim polaznicima u riziku (bez vjezbe 14+ dana ili pad rezultata; pragovi iz config/training.php).
 * Polaznik je "njegov" ako je sa instruktorom imao termin voznje u zadnjih `instructor_link_days` dana ili ga ima unaprijed.
 * Isti polaznik se istom instruktoru prijavljuje najvise jednom u `instructor_notice_days` dana. Informacija je samo za planiranje
 * razgovora sa polaznikom; nikakva odluka o polazniku se ne donosi automatski.
 */
final class InstructorRiskNotifier
{
    public function __construct(private readonly SchoolDashboard $dashboard) {}

    /** @return int broj poslanih e-poruka (po instruktoru jedna) */
    public function run(string $organizationId, ?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $cfg = (array) config('training.dashboard', []);
        $linkDays = max(1, Cast::int($cfg['instructor_link_days'] ?? 60));
        $noticeDays = max(1, Cast::int($cfg['instructor_notice_days'] ?? 14));

        $risk = $this->dashboard->atRisk($organizationId, $now->startOfDay());
        $reasons = [];
        foreach ($risk['inactive'] as $row) {
            $reasons[$row['student_id']] = ['name' => $row['name'], 'reason' => 'inactive'];
        }
        foreach ($risk['declining'] as $row) {
            $reasons[$row['student_id']] ??= ['name' => $row['name'], 'reason' => 'declining'];
        }
        if ($reasons === []) {
            return 0;
        }

        $instructors = DB::table('instructors')->join('users', 'users.id', '=', 'instructors.user_id')
            ->where('instructors.organization_id', $organizationId)->where('instructors.status', 'active')->whereNotNull('users.email')
            ->get(['instructors.id', 'instructors.display_name', 'users.email']);

        $sent = 0;
        foreach ($instructors as $instructor) {
            $mine = DB::table('lessons')->join('enrollments', 'enrollments.id', '=', 'lessons.enrollment_id')
                ->where('lessons.organization_id', $organizationId)->where('enrollments.organization_id', $organizationId)
                ->where('lessons.instructor_id', $instructor->id)->where('lessons.lesson_status', '!=', 'cancelled')
                ->where('lessons.starts_at', '>=', $now->subDays($linkDays))->whereIn('enrollments.student_id', array_keys($reasons))
                ->distinct()->pluck('enrollments.student_id')->all();
            if ($mine === []) {
                continue;
            }
            $recent = DB::table('instructor_risk_notices')->where('organization_id', $organizationId)->where('instructor_id', $instructor->id)
                ->where('notified_at', '>=', $now->subDays($noticeDays))->pluck('student_id')->all();
            $fresh = array_values(array_diff(array_map(Cast::str(...), $mine), array_map(Cast::str(...), $recent)));
            if ($fresh === []) {
                continue;
            }

            $lines = [];
            foreach ($fresh as $studentId) {
                $lines[] = ['name' => $reasons[$studentId]['name'], 'reason' => $reasons[$studentId]['reason']];
            }
            Mail::to(Cast::str($instructor->email))->send(new InstructorRiskNotice(Cast::str($instructor->display_name), $lines));
            foreach ($fresh as $studentId) {
                DB::table('instructor_risk_notices')->insert([
                    'organization_id' => $organizationId, 'instructor_id' => $instructor->id, 'student_id' => $studentId,
                    'reason' => $reasons[$studentId]['reason'], 'notified_at' => $now,
                ]);
            }
            $sent++;
        }

        return $sent;
    }
}
