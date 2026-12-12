<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Integration\ApiKeyService;
use App\Domain\Simulator\LaunchCodes;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\Organization;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorBooking;
use App\Models\SimulatorSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class SimulatorApiTest extends DatabaseTestCase
{
    use BuildsSchool;

    /** @return array{0: Student, 1: User} */
    private function studentWithAssignment(): array
    {
        $this->school();
        [$student, , $user] = $this->student();
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        SimulatorAssignment::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $scenario->id, 'required_passes' => 2, 'note' => 'Vježbaj STOP']);

        return [$student, $user];
    }

    private function asSimulator(User $user): void
    {
        $this->flushHeaders();
        $this->withToken($user->createToken('sim', ['simulator'])->plainTextToken);
    }

    /** @param array<string, mixed> $over */
    private function payload(array $over = []): array
    {
        return $over + [
            'sessionId' => 'sess-'.bin2hex(random_bytes(6)), 'client' => 'web', 'scenarioId' => '001-stop-semafor', 'scenarioVersion' => '0.1.0',
            'rulesetId' => 'ilustrativni-b', 'rulesetVersion' => '0.1.0', 'startedAt' => now()->subMinutes(5)->toIso8601String(), 'durationS' => 240,
            'points' => 3, 'passed' => true, 'contentHash' => hash('sha256', random_bytes(8)),
            'violations' => [['type' => 'speeding', 't' => 61.5, 'z' => 140.2, 'note' => '58 km/h u zoni 50']],
        ];
    }

    public function test_portal_code_is_exchanged_once_for_a_simulator_only_token(): void
    {
        [, $user] = $this->studentWithAssignment();
        $code = app(LaunchCodes::class)->issue('portal', ['user_id' => $user->id, 'organization_id' => $this->org->id]);

        $token = $this->postJson('/simulator/v1/token/exchange', ['code' => $code])->assertOk()->assertJsonPath('data.tokenType', 'Bearer')->json('data.token');
        $this->postJson('/simulator/v1/token/exchange', ['code' => $code])->assertStatus(401);
        $this->postJson('/simulator/v1/token/exchange', ['code' => str_repeat('a', 40)])->assertStatus(401);

        $this->withToken($token)->getJson('/simulator/v1/assignments')->assertOk()->assertJsonPath('data.0.scenario.id', '001-stop-semafor');
        // Scope: token simulatora ne otvara ostale rute polaznika.
        $this->withToken($token)->getJson('/public/student/me')->assertForbidden();
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'simulator.token_issued']);
    }

    public function test_assignments_carry_ruleset_version_threshold_and_progress(): void
    {
        [, $user] = $this->studentWithAssignment();
        $this->asSimulator($user);

        $item = $this->getJson('/simulator/v1/assignments')->assertOk()->json('data.0');
        $this->assertSame(['ilustrativni-b', '0.1.0', 5, false], [$item['ruleset']['id'], $item['ruleset']['version'], $item['ruleset']['failAtPoints'], $item['ruleset']['official']]);
        $this->assertSame([2, 0, false], [$item['requiredPasses'], $item['passes'], $item['completed']]);
        $this->assertSame(3, $item['ruleset']['violations']['speeding']['points']);
    }

    public function test_session_is_stored_idempotently_with_server_side_scoring(): void
    {
        [$student, $user] = $this->studentWithAssignment();
        $this->asSimulator($user);
        $body = $this->payload();

        $this->postJson('/simulator/v1/sessions', $body)->assertCreated()->assertJsonPath('data.status', 'created')->assertJsonPath('data.passed', true)->assertJsonPath('data.adjusted', false);
        $this->postJson('/simulator/v1/sessions', $body)->assertOk()->assertJsonPath('data.status', 'duplicate');
        $this->postJson('/simulator/v1/sessions', ['contentHash' => hash('sha256', 'x')] + $body)->assertStatus(409);

        $this->assertSame(1, SimulatorSession::query()->count());
        $session = SimulatorSession::query()->firstOrFail();
        $this->assertSame([$student->id, 'web', 3, 1], [$session->student_id, $session->source, $session->points, $session->violations()->count()]);
        $this->assertNotNull($session->assignment_id);

        $this->getJson('/simulator/v1/assignments')->assertJsonPath('data.0.passes', 1);
    }

    public function test_client_cannot_inflate_result_and_invalid_input_is_rejected(): void
    {
        $this->studentWithAssignment();
        [, $user] = $this->studentWithAssignment();
        $this->asSimulator($user);

        // Klijent kaze "polozeno, 0 bodova", ali prekrsaj STOP nosi 5 bodova = prag: server odlucuje.
        $lie = $this->payload(['points' => 0, 'passed' => true, 'violations' => [['type' => 'stop_not_made', 't' => 20]]]);
        $this->postJson('/simulator/v1/sessions', $lie)->assertCreated()->assertJsonPath('data.passed', false)->assertJsonPath('data.points', 5)->assertJsonPath('data.adjusted', true);

        $this->postJson('/simulator/v1/sessions', $this->payload(['violations' => [['type' => 'teleport', 't' => 1]]]))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['rulesetVersion' => '9.9.9']))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['scenarioId' => 'nepostoji']))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['durationS' => 99999]))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['startedAt' => now()->addDay()->toIso8601String()]))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['client' => 'cockpit']))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['contentHash' => 'nije-hash']))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['appointmentId' => '00000000-0000-4000-8000-000000000000']))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['replay' => ['video_base64' => 'AAAA']]))->assertStatus(422);
        $many = array_fill(0, 201, ['type' => 'speeding', 't' => 1]);
        $this->postJson('/simulator/v1/sessions', $this->payload(['violations' => $many]))->assertStatus(422);
        $this->postJson('/simulator/v1/sessions', $this->payload(['violations' => [['type' => 'speeding', 't' => 1, 'note' => str_repeat('x', 70000)]]]))->assertStatus(413);
    }

    public function test_replay_metadata_and_appointment_link_are_kept_without_video(): void
    {
        [$student, $user] = $this->studentWithAssignment();
        $this->asSimulator($user);
        $simulatorId = (string) Str::uuid();
        DB::table('simulators')->insert(['id' => $simulatorId, 'organization_id' => $this->org->id, 'location_id' => $this->location->id, 'name' => 'Kokpit 1', 'status' => 'active']);
        $booking = SimulatorBooking::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'simulator_id' => $simulatorId, 'starts_at' => now()->subHour(), 'ends_at' => now(), 'status' => 'completed']);

        $this->postJson('/simulator/v1/sessions', $this->payload(['appointmentId' => $booking->id, 'replayRef' => 'replay/abc', 'replay' => ['format' => 'json', 'frames' => 1200, 'size_bytes' => 48000]]))->assertCreated();
        $session = SimulatorSession::query()->firstOrFail();
        $this->assertSame($booking->id, $session->simulator_booking_id);
        $this->assertSame(['format' => 'json', 'frames' => 1200, 'size_bytes' => 48000, 'storage_ref' => 'replay/abc'], $session->replay_meta);
        $this->getJson('/simulator/v1/appointments/'.$booking->id)->assertOk()->assertJsonPath('data.id', $booking->id);
        $this->getJson('/simulator/v1/appointments/00000000-0000-4000-8000-000000000000')->assertNotFound();
    }

    public function test_student_cannot_post_for_someone_elses_session_id(): void
    {
        [, $userA] = $this->studentWithAssignment();
        [, , $userB] = $this->student();
        $body = $this->payload();
        $this->asSimulator($userA);
        $this->postJson('/simulator/v1/sessions', $body)->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->asSimulator($userB);
        $this->postJson('/simulator/v1/sessions', $body)->assertStatus(409);
    }

    private function stationKey(array $scopes = [ApiKeyService::SCOPE_SIMULATOR_STATION]): string
    {
        $issued = app(ApiKeyService::class)->issue('Kokpit 1', $scopes, $this->staff(), 90, 600);
        $this->selectOrganization($this->org->id);

        return $issued['secret'];
    }

    public function test_cockpit_station_lists_students_by_short_label_and_syncs_offline_queue_idempotently(): void
    {
        [$student] = $this->studentWithAssignment();
        $student->forceFill(['first_name' => 'Amir', 'last_name' => 'Hodžić', 'email' => 'tajna@example.test'])->save();
        $secret = $this->stationKey();
        $auth = ['Authorization' => 'Bearer '.$secret];

        $list = $this->withHeaders($auth)->getJson('/simulator/v1/station/students?q=ami')->assertOk();
        $this->assertSame('Amir H.', $list->json('data.0.label'));
        $this->assertStringNotContainsString('tajna@example.test', $list->getContent());
        $this->withHeaders($auth)->getJson('/simulator/v1/station/students/'.$student->id.'/assignments')->assertOk()->assertJsonPath('data.0.scenario.id', '001-stop-semafor');

        $one = $this->payload(['client' => 'cockpit', 'studentId' => $student->id, 'stationId' => 'kokpit-1']);
        $two = $this->payload(['client' => 'cockpit', 'studentId' => $student->id, 'stationId' => 'kokpit-1', 'violations' => [['type' => 'red_light', 't' => 100]]]);
        $bad = $this->payload(['client' => 'cockpit', 'studentId' => '00000000-0000-4000-8000-000000000000', 'stationId' => 'kokpit-1']);

        $first = $this->withHeaders($auth)->postJson('/simulator/v1/station/sessions', ['sessions' => [$one, $two, $bad]])->assertOk();
        $this->assertSame(['created', 'created', 'rejected'], array_column($first->json('data'), 'status'));
        $again = $this->withHeaders($auth)->postJson('/simulator/v1/station/sessions', ['sessions' => [$one, $two]])->assertOk();
        $this->assertSame(['duplicate', 'duplicate'], array_column($again->json('data'), 'status'));
        $this->selectOrganization($this->org->id);
        $this->assertSame(2, SimulatorSession::query()->where('source', 'cockpit')->count());
        $this->assertSame(['kokpit-1'], SimulatorSession::query()->pluck('station_id')->unique()->values()->all());
        $this->assertFalse(SimulatorSession::query()->where('client_session_id', $two['sessionId'])->firstOrFail()->passed);

        $single = $this->payload(['client' => 'cockpit', 'studentId' => $student->id, 'stationId' => 'kokpit-1']);
        $this->withHeaders($auth)->postJson('/simulator/v1/station/sessions', $single)->assertCreated();
        $this->withHeaders($auth)->postJson('/simulator/v1/station/sessions', $single)->assertOk();
        $this->withHeaders($auth)->postJson('/simulator/v1/station/sessions', ['stationId' => null] + $single)->assertStatus(422);
        $this->withHeaders($auth)->postJson('/simulator/v1/station/sessions', ['sessions' => array_fill(0, 51, $one)])->assertStatus(422);
    }

    public function test_station_endpoints_need_the_station_scope_and_never_cross_schools(): void
    {
        [$student] = $this->studentWithAssignment();
        $lessonsOnly = $this->stationKey([ApiKeyService::SCOPE_LESSONS]);
        $this->withHeaders(['Authorization' => 'Bearer '.$lessonsOnly])->getJson('/simulator/v1/station/students')->assertForbidden();
        $this->flushHeaders();
        $this->getJson('/simulator/v1/station/students')->assertUnauthorized();

        $other = Organization::factory()->create();
        $this->selectOrganization($other->id);
        $foreignKey = app(ApiKeyService::class)->issue('Tuđa', [ApiKeyService::SCOPE_SIMULATOR_STATION], null, 90, 60)['secret'];
        $this->selectOrganization($this->org->id);
        $this->withHeaders(['Authorization' => 'Bearer '.$foreignKey])->getJson('/simulator/v1/station/students/'.$student->id.'/assignments')->assertNotFound();
        $this->withHeaders(['Authorization' => 'Bearer '.$foreignKey])->getJson('/simulator/v1/station/students')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_station_launch_code_gives_student_and_assignment_once(): void
    {
        [$student] = $this->studentWithAssignment();
        $assignment = SimulatorAssignment::query()->firstOrFail();
        $secret = $this->stationKey();
        $code = app(LaunchCodes::class)->issue('station', ['organization_id' => $this->org->id, 'student_id' => $student->id, 'assignment_id' => $assignment->id]);
        $auth = ['Authorization' => 'Bearer '.$secret];

        $this->withHeaders($auth)->postJson('/simulator/v1/station/launch', ['code' => $code])->assertOk()->assertJsonPath('data.studentId', $student->id)->assertJsonPath('data.assignment.assignmentId', $assignment->id);
        $this->withHeaders($auth)->postJson('/simulator/v1/station/launch', ['code' => $code])->assertNotFound();
    }
}
