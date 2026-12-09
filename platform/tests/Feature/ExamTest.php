<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExamType;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Organization;
use App\Models\Student;
use Tests\DatabaseTestCase;

final class ExamTest extends DatabaseTestCase
{
    public function test_theory_exam_is_listed_for_its_student(): void
    {
        $exam = $this->exam();

        $this->assertSame(ExamType::Theory, $exam->exam_type);
        $this->assertSame([$exam->id], Exam::query()->where('student_id', $exam->student_id)->pluck('id')->all());
    }

    public function test_exam_records_are_scoped_to_the_active_organization(): void
    {
        $first = $this->exam();
        $this->exam();

        $this->selectOrganization($first->organization_id);

        $this->assertSame([$first->id], Exam::query()->pluck('id')->all());
    }

    public function test_exam_result_reports_passed_and_failed(): void
    {
        $exam = $this->exam([
            'exam_type' => 'practical', 'exam_status' => 'passed', 'score' => 85, 'max_score' => 100,
        ]);

        $this->assertTrue($exam->isPassed());
        $this->assertSame(85, $exam->score);

        $exam->update(['exam_status' => 'failed']);

        $this->assertFalse($exam->isPassed());
    }

    private function exam(array $attributes = []): Exam
    {
        $organization = Organization::factory()->create();
        $this->selectOrganization($organization->id);
        $student = Student::factory()->create(['organization_id' => $organization->id]);
        $enrollment = Enrollment::factory()->create(['organization_id' => $organization->id, 'student_id' => $student->id]);

        return Exam::factory()->create($attributes + [
            'organization_id' => $organization->id, 'student_id' => $student->id, 'enrollment_id' => $enrollment->id,
        ]);
    }
}
