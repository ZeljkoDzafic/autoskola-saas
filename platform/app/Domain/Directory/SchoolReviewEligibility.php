<?php

declare(strict_types=1);

namespace App\Domain\Directory;

use Illuminate\Support\Facades\DB;

/**
 * Ocjenu škole smije dati samo njen polaznik koji je stvarno bio na obuci: bar jedan odrađen čas vožnje ili
 * održan (položen/pao) ispit u toj školi. Svi upiti su vezani za organization_id (tenant pravilo 1).
 */
final class SchoolReviewEligibility
{
    public function canReview(string $organizationId, string $studentId): bool
    {
        $lesson = DB::table('lessons')->join('enrollments', 'enrollments.id', '=', 'lessons.enrollment_id')
            ->where('lessons.organization_id', $organizationId)->where('enrollments.organization_id', $organizationId)
            ->where('enrollments.student_id', $studentId)->where('lessons.lesson_status', 'completed')->exists();

        return $lesson || DB::table('exams')->where('organization_id', $organizationId)->where('student_id', $studentId)
            ->whereIn('exam_status', ['passed', 'failed'])->exists();
    }
}
