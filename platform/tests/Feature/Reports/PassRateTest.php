<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Domain\Reports\PassRateReport;
use App\Models\Exam;
use App\Models\Lesson;
use Carbon\CarbonImmutable;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class PassRateTest extends DatabaseTestCase
{
    use BuildsSchool;

    /** @param array<string, mixed> $extra */
    private function exam(string $enrollmentId, string $studentId, string $type, string $status, string $at, ?string $instructorId, array $extra = []): void
    {
        Exam::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollmentId, 'student_id' => $studentId, 'exam_type' => $type,
            'exam_status' => $status, 'scheduled_at' => $at, 'instructor_id' => $instructorId] + $extra);
    }

    public function test_pass_rate_by_type_category_instructor_and_month_excludes_other_periods_and_tenants(): void
    {
        $this->school();
        $a = $this->instructor('Anes');
        $b = $this->instructor('Branka');
        [$s1, $e1] = $this->student('B');
        [$s2, $e2] = $this->student('C');
        $this->exam($e1->id, $s1->id, 'theory', 'passed', '2027-01-10 10:00:00+00', null);
        $this->exam($e2->id, $s2->id, 'theory', 'failed', '2027-01-11 10:00:00+00', null);
        $this->exam($e1->id, $s1->id, 'practical', 'passed', '2027-02-10 10:00:00+00', $a->id);
        $this->exam($e1->id, $s1->id, 'practical', 'failed', '2027-02-12 10:00:00+00', $a->id);
        $this->exam($e2->id, $s2->id, 'practical', 'passed', '2027-02-14 10:00:00+00', $b->id);
        $this->exam($e2->id, $s2->id, 'practical', 'no_show', '2027-02-15 10:00:00+00', $b->id);
        $this->exam($e2->id, $s2->id, 'practical', 'passed', '2026-12-31 10:00:00+00', $b->id);
        $firstOrg = $this->org->id;

        $this->school();
        [$x, $ex] = $this->student('B');
        $this->exam($ex->id, $x->id, 'theory', 'failed', '2027-01-10 10:00:00+00', null);

        $report = app(PassRateReport::class)->build($firstOrg, CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-12-31'));

        $this->assertSame(['passed' => 3, 'failed' => 2, 'rate' => 60.0], $report['total']);
        $byType = array_column($report['by_type'], null, 'key');
        $this->assertSame([1, 1, 50.0], [$byType['theory']['passed'], $byType['theory']['failed'], $byType['theory']['rate']]);
        $this->assertSame([2, 1], [$byType['practical']['passed'], $byType['practical']['failed']]);
        $byCategory = array_column($report['by_category'], null, 'key');
        $this->assertSame([2, 1], [$byCategory['B']['passed'], $byCategory['B']['failed']]);
        $byInstructor = array_column($report['by_instructor'], null, 'label');
        $this->assertSame(50.0, $byInstructor['Anes']['rate']);
        $this->assertSame(100.0, $byInstructor['Branka']['rate']);
        $this->assertSame(['2027-01', '2027-02'], array_column($report['trend'], 'key'));
        $this->assertSame(1, $report['no_shows']['exams']);
    }

    public function test_no_show_counts_for_lessons_and_theory_and_instructor_filter(): void
    {
        $this->school();
        $a = $this->instructor('Anes');
        $b = $this->instructor('Branka');
        $vehicle = $this->vehicle();
        [, $enrollment] = $this->student();
        $base = ['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'vehicle_id' => $vehicle->id];
        Lesson::create($base + ['instructor_id' => $a->id, 'lesson_status' => 'no_show', 'attendance_status' => 'absent', 'starts_at' => '2027-03-01 09:00:00+00', 'ends_at' => '2027-03-01 10:00:00+00']);
        Lesson::create($base + ['instructor_id' => $b->id, 'lesson_status' => 'no_show', 'attendance_status' => 'absent', 'starts_at' => '2027-03-02 09:00:00+00', 'ends_at' => '2027-03-02 10:00:00+00']);

        $all = app(PassRateReport::class)->build($this->org->id, CarbonImmutable::parse('2027-03-01'), CarbonImmutable::parse('2027-03-31'));
        $mine = app(PassRateReport::class)->build($this->org->id, CarbonImmutable::parse('2027-03-01'), CarbonImmutable::parse('2027-03-31'), $a->id);

        $this->assertSame([2, 1], [$all['no_shows']['lessons'], $mine['no_shows']['lessons']]);
    }

    public function test_csv_export_requires_permission_and_returns_sections(): void
    {
        $this->school();
        $staff = $this->staff();
        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->withHeaders(['Accept-Language' => 'sr']);

        $response = $this->get('/practice/izvjestaji/prolaznost.csv?from=2027-01-01&to=2027-12-31')->assertOk();
        $this->assertStringContainsString('Po kategoriji', $response->streamedContent());
        $this->get('/practice/izvjestaji/prolaznost.csv?from=2027-12-31&to=2027-01-01')->assertSessionHasErrors('to');
    }
}
