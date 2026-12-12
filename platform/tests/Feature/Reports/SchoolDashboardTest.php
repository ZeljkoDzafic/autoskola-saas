<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Domain\Reports\SchoolDashboard;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class SchoolDashboardTest extends DatabaseTestCase
{
    use BuildsSchool;

    public function test_weak_areas_and_hard_questions_respect_minimum_samples(): void
    {
        $this->school();
        config(['training.dashboard.min_area_answers' => 4, 'training.dashboard.min_question_answers' => 2]);
        $bank = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'S']);
        $qs = [];
        foreach (['Znakovi' => 2, 'Pravila' => 1] as $area => $n) {
            foreach (range(1, $n) as $i) {
                $q = Question::create(['organization_id' => $this->org->id, 'question_bank_id' => $bank->id, 'category' => 'B', 'area' => $area, 'question_text' => "$area $i", 'correct_answer' => 'T']);
                QuestionOption::create(['organization_id' => $this->org->id, 'question_id' => $q->id, 'option_text' => 'T', 'is_correct' => true, 'sort_order' => 0]);
                $qs[$area][] = $q;
            }
        }
        foreach (range(1, 2) as $_) {
            [$s] = $this->student();
            $a = TestAttempt::create(['organization_id' => $this->org->id, 'student_id' => $s->id, 'question_bank_id' => $bank->id, 'status' => 'completed', 'mode' => 'exam', 'score' => 1, 'max_score' => 3, 'started_at' => now(), 'finished_at' => now()]);
            foreach ([[$qs['Znakovi'][0], false], [$qs['Znakovi'][1], true], [$qs['Pravila'][0], true]] as [$q, $ok]) {
                TestAnswer::create(['organization_id' => $this->org->id, 'test_attempt_id' => $a->id, 'question_id' => $q->id, 'option_id' => null, 'is_correct' => $ok]);
            }
        }

        $d = app(SchoolDashboard::class)->build($this->org->id);

        $this->assertSame(['Znakovi'], array_column($d['weak_areas'], 'area'), 'Pravila has only 2 answers: below the sample minimum');
        $this->assertSame([4, 2, 50, 2], [$d['weak_areas'][0]['answered'], $d['weak_areas'][0]['correct'], $d['weak_areas'][0]['percent'], $d['weak_areas'][0]['students']]);
        $this->assertSame('Znakovi 1', $d['hard_questions'][0]['text']);
        $this->assertSame(100, $d['hard_questions'][0]['wrong_percent']);
    }

    public function test_inactive_students_with_exam_first_and_occupancy(): void
    {
        $this->school();
        $today = CarbonImmutable::parse('2027-03-01');
        [$stale, $enrollment] = $this->student();
        [$active] = $this->student();
        $bank = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true, 'source_type' => 'school_own', 'source_name' => 'S']);
        TestAttempt::create(['organization_id' => $this->org->id, 'student_id' => $active->id, 'question_bank_id' => $bank->id, 'status' => 'completed', 'mode' => 'practice', 'score' => 1, 'max_score' => 1, 'started_at' => '2027-02-27', 'finished_at' => '2027-02-27']);
        DB::table('exams')->insert(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'student_id' => $stale->id, 'exam_type' => 'theory', 'exam_status' => 'scheduled', 'scheduled_at' => '2027-03-10 09:00:00']);

        $instructor = $this->instructor();
        DB::table('instructor_availabilities')->insert(['organization_id' => $this->org->id, 'instructor_id' => $instructor->id, 'weekday' => 1, 'starts_time' => '08:00', 'ends_time' => '12:00']);
        DB::table('lessons')->insert(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $this->vehicle()->id, 'lesson_status' => 'scheduled', 'starts_at' => '2027-03-08 08:00:00+00', 'ends_at' => '2027-03-08 10:00:00+00']);

        $d = app(SchoolDashboard::class)->build($this->org->id, $today);

        $this->assertSame([$stale->id], array_column($d['inactive'], 'student_id'));
        $this->assertSame('2027-03-10', $d['inactive'][0]['exam_on']);
        // 2027-03-01 je ponedjeljak: dva ponedjeljka u 14 dana x 240 min; zakazano 120 min.
        $this->assertSame([480, 120, 25], [$d['occupancy']['capacity_minutes'], $d['occupancy']['booked_minutes'], $d['occupancy']['percent']]);
    }

    public function test_dashboard_page_renders_for_school_staff_and_is_denied_to_instructors(): void
    {
        $this->school();
        $admin = $this->staff('admin');
        $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id])->get('/practice/pregled-skole')
            ->assertOk()->assertSee(__('smart.dashboard.privacy_note'), false);
        $this->assertSame(1, DB::table('access_audit_logs')->where('action', 'dashboard.viewed')->count());

        $this->instructor('Ins', true);
        $instructorUser = User::query()->whereHas('organizationMemberships', fn ($q) => $q->where('role', 'instructor'))->firstOrFail();
        $this->actingAs($instructorUser)->withSession(['active_organization_id' => $this->org->id])->get('/practice/pregled-skole')->assertForbidden();
    }
}
