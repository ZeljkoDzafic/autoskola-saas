<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Requirements\ExamRequirements;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\DrivingSession;
use App\Models\ExamRequirementSetting;
use App\Models\RealExamRecord;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorBooking;
use App\Models\SimulatorSession;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class DrivingAndExamTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function lesson(string $enrollmentId, int $minutes): string
    {
        $id = (string) Str::uuid();
        DB::table('lessons')->insert([
            'id' => $id, 'organization_id' => $this->org->id, 'enrollment_id' => $enrollmentId, 'instructor_id' => $this->instructor('I'.random_int(1, 99999))->id, 'vehicle_id' => $this->vehicle('B', 'P-'.random_int(1000, 9999))->id,
            'lesson_status' => 'completed', 'attendance_status' => 'present', 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addMinutes($minutes),
        ]);

        return $id;
    }

    private function sim(string $studentId, string $source, int $seconds, bool $passed = true, ?string $bookingId = null): void
    {
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        SimulatorSession::create([
            'organization_id' => $this->org->id, 'student_id' => $studentId, 'scenario_id' => $scenario->id, 'simulator_booking_id' => $bookingId, 'client_session_id' => 's-'.Str::random(12), 'source' => $source,
            'station_id' => $source === 'cockpit' ? 'k1' : null, 'scenario_key' => $scenario->key, 'scenario_version' => $scenario->version, 'ruleset_key' => $scenario->ruleset_key, 'ruleset_version' => $scenario->ruleset_version,
            'started_at' => now()->subHour(), 'duration_s' => $seconds, 'points' => 0, 'passed' => $passed, 'content_hash' => hash('sha256', Str::random(8)),
        ]);
    }

    public function test_real_car_driving_is_added_to_requirements_without_double_counting_lesson_linked_records(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        ExamRequirementSetting::create(['organization_id' => $this->org->id, 'category' => 'B', 'min_driving_minutes' => 120]);
        $svc = app(ExamRequirements::class);

        $lessonId = $this->lesson($enrollment->id, 60);
        $this->assertSame(60, $svc->forEnrollment($enrollment)['conditions'][0]['current']);

        // Zapis vezan za termin: minute vec nosi termin, ne dupliraju se.
        DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'lesson_id' => $lessonId, 'driven_on' => today(), 'duration_minutes' => 60]);
        $this->assertSame(60, $svc->forEnrollment($enrollment)['conditions'][0]['current']);

        // Samostalan zapis (bez termina) se sabira; upis se vezuje sam kad polaznik ima jedan aktivan upis.
        $standalone = DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'driven_on' => today(), 'duration_minutes' => 45]);
        $this->assertSame($enrollment->id, $standalone->enrollment_id);
        $r = $svc->forEnrollment($enrollment);
        $this->assertSame([105, 120, false], [$r['conditions'][0]['current'], $r['conditions'][0]['required'], $r['conditions'][0]['met']]);
        DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'driven_on' => today(), 'duration_minutes' => 15]);
        $this->assertTrue($svc->forEnrollment($enrollment)['conditions'][0]['met']);
    }

    public function test_driving_record_cannot_link_to_a_lesson_of_another_student(): void
    {
        $this->school();
        [$student] = $this->student();
        [, $otherEnrollment] = $this->student();
        $lessonId = $this->lesson($otherEnrollment->id, 30);

        $this->expectException(InvalidArgumentException::class);
        DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'lesson_id' => $lessonId, 'driven_on' => today(), 'duration_minutes' => 30]);
    }

    public function test_simulator_minutes_and_passes_use_cockpit_sessions_without_booking_and_never_web_practice(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        ExamRequirementSetting::create(['organization_id' => $this->org->id, 'category' => 'B', 'min_simulator_minutes' => 30, 'min_simulator_passed_sessions' => 2]);
        $svc = app(ExamRequirements::class);

        $this->sim($student->id, 'web', 3600);
        $by = fn () => array_column($svc->forEnrollment($enrollment)['conditions'], null, 'key');
        $this->assertSame([0, 1], [$by()['simulator_minutes']['current'], $by()['simulator_passes']['current']]);

        $this->sim($student->id, 'cockpit', 1200);
        $simId = (string) Str::uuid();
        DB::table('simulators')->insert(['id' => $simId, 'organization_id' => $this->org->id, 'location_id' => $this->location->id, 'name' => 'K1', 'status' => 'active']);
        $booking = SimulatorBooking::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'simulator_id' => $simId, 'starts_at' => now()->subHours(3), 'ends_at' => now()->subHours(2)->subMinutes(30), 'status' => 'completed']);
        // Sesija vezana za termin: minute nosi termin (30 min), sesija se ne sabira ponovo.
        $this->sim($student->id, 'cockpit', 1800, true, $booking->id);

        $this->assertSame([50, 3], [$by()['simulator_minutes']['current'], $by()['simulator_passes']['current']]);
        $this->assertTrue($by()['simulator_minutes']['met']);
        $this->assertTrue($by()['simulator_passes']['met']);
    }

    public function test_real_exam_records_number_attempts_and_stay_a_school_record(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        $make = fn (string $kind, string $result) => RealExamRecord::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'kind' => $kind, 'taken_on' => today(), 'result' => $result, 'committee_ref' => 'K-12']);

        $this->assertSame(1, $make('theory', 'failed')->attempt_no);
        $this->assertSame(2, $make('theory', 'passed')->attempt_no);
        $this->assertSame(1, $make('driving', 'absent')->attempt_no);
        $this->assertSame(2, RealExamRecord::query()->where('kind', 'theory')->count());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'created.real_exam_records']);

        $this->expectException(QueryException::class);
        DB::table('real_exam_records')->insert(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'theory', 'taken_on' => today(), 'result' => 'maybe']);
    }

    public function test_panel_pages_render_for_staff_and_readiness_board_shows_simulator_and_driving(): void
    {
        $this->school();
        $admin = $this->staff('admin');
        [$student, $enrollment] = $this->student();
        $this->sim($student->id, 'cockpit', 600, false);
        DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'driven_on' => today(), 'duration_minutes' => 40, 'skill_ratings' => ['parking' => 4]]);
        SimulatorAssignment::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => app(ScenarioCatalog::class)->find('001-stop-semafor')->id]);
        RealExamRecord::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'theory', 'taken_on' => today(), 'result' => 'passed']);

        $as = fn () => $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id]);
        foreach (['simulator-dodjele', 'voznje', 'pravi-ispiti', 'konzola-kokpita', 'rezultati-simulatora', 'uslovi-za-ispit'] as $slug) {
            $as()->get('/practice/'.$slug)->assertOk();
        }
        $as()->get('/practice/rezultati-simulatora?studentId='.$student->id)->assertOk()->assertSee(__('simulator.top_violations'))->assertSee('<svg class="sim-chart"', false);
        $as()->get('/practice/spremnost-za-ispit')->assertOk()->assertSee(__('simulator.board.disclaimer'))->assertSee(__('simulator.board.sim_line', ['sessions' => 1, 'rate' => 0]));
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'simulator.results_viewed', 'resource_id' => $student->id]);
        $this->assertSame($enrollment->student_id, $student->id);
    }
}
