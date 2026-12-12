<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Guardians\GuardianAccess;
use App\Domain\Privacy\AccountErasure;
use App\Domain\Privacy\StudentDataExport;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\DrivingSession;
use App\Models\GuardianLink;
use App\Models\RealExamRecord;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorSession;
use App\Models\SimulatorViolation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class SimulatorPrivacyTest extends DatabaseTestCase
{
    use BuildsSchool;

    public function test_export_contains_simulator_and_driving_data_and_erasure_removes_results_and_free_text(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        $student->forceFill(['first_name' => 'Ana', 'last_name' => 'Petrovic', 'email' => 'ana@example.test'])->save();
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        SimulatorAssignment::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $scenario->id]);
        $session = SimulatorSession::create([
            'organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $scenario->id, 'client_session_id' => 'p-'.Str::random(10), 'source' => 'web', 'scenario_key' => $scenario->key,
            'scenario_version' => '0.1.0', 'ruleset_key' => 'ilustrativni-b', 'ruleset_version' => '0.1.0', 'started_at' => now(), 'duration_s' => 60, 'points' => 3, 'passed' => true, 'content_hash' => str_repeat('b', 64),
        ]);
        SimulatorViolation::create(['organization_id' => $this->org->id, 'session_id' => $session->id, 'type' => 'speeding', 't_s' => 5, 'points' => 3, 'note' => 'slobodan tekst']);
        DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'driven_on' => today(), 'duration_minutes' => 45, 'route_notes' => 'Ulica X', 'notes' => 'Tajna napomena']);
        RealExamRecord::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'kind' => 'theory', 'taken_on' => today(), 'result' => 'failed', 'committee_ref' => 'K-7', 'note' => 'napomena']);

        $export = app(StudentDataExport::class)->build($user);
        $school = $export['schools'][0];
        $this->assertCount(1, $school['simulator_sessions']);
        $this->assertCount(1, $school['simulator_violations']);
        $this->assertCount(1, $school['driving_sessions']);
        $this->assertSame('failed', $school['real_exam_records'][0]->result);
        $this->assertStringNotContainsString('content_hash', json_encode($school['simulator_sessions'], JSON_THROW_ON_ERROR));

        $this->selectOrganization($this->org->id);
        app(AccountErasure::class)->execute($user);
        $this->selectOrganization($this->org->id);

        $this->assertSame(0, DB::table('simulator_sessions')->count() + DB::table('simulator_violations')->count() + DB::table('simulator_assignments')->count());
        $driving = DB::table('driving_sessions')->first();
        $this->assertSame([null, null, 45], [$driving->route_notes, $driving->notes, $driving->duration_minutes]);
        $this->assertNull(DB::table('real_exam_records')->value('committee_ref'));
    }

    public function test_results_never_hold_personal_data_columns(): void
    {
        $columns = DB::table('information_schema.columns')->where('table_schema', 'public')->whereIn('table_name', ['simulator_sessions', 'simulator_violations'])->pluck('column_name')->all();

        foreach (['first_name', 'last_name', 'email', 'phone', 'jmbg', 'date_of_birth', 'name'] as $personal) {
            $this->assertNotContains($personal, $columns);
        }
    }

    public function test_guardian_view_shows_a_read_only_simulator_and_driving_summary_for_the_minor(): void
    {
        $this->school();
        [$student] = $this->student();
        $student->forceFill(['date_of_birth' => now()->subYears(16)->toDateString()])->save();
        $admin = $this->staff('admin');
        DrivingSession::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'driven_on' => today(), 'duration_minutes' => 30]);
        $token = app(GuardianAccess::class)->issue($student, 'Roditelj', 'parent', 'written_on_file', null, $admin);

        $this->flushSession();
        $response = $this->get('/roditelj/'.$token)->assertOk();
        $response->assertSee(__('simulator.portal.title'))->assertSee(__('simulator.disclaimer'));
        $this->assertSame(1, GuardianLink::withoutGlobalScopes()->count());
    }
}
