<?php

declare(strict_types=1);

namespace Tests\Feature\Guardians;

use App\Domain\Guardians\GuardianAccess;
use App\Domain\Guardians\GuardianAccessRejected;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\GuardianLink;
use App\Models\Organization;
use App\Models\SimulatorSession;
use App\Models\Student;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class GuardianAccessTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private function minor(int $age = 15): Student
    {
        $this->school();
        [$student] = $this->student();
        $student->forceFill(['date_of_birth' => now()->subYears($age)->subDays(10)])->save();

        return $student->refresh();
    }

    private function issue(Student $student, int $days = 30): string
    {
        return app(GuardianAccess::class)->issue($student, 'Majka Test', 'parent', 'written_on_file', null, $this->staff(), $days);
    }

    public function test_link_is_issued_only_for_minors_with_consent_recorded_and_audited(): void
    {
        $student = $this->minor();
        $token = $this->issue($student);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.[A-Za-z0-9]{40}$/', $token);
        $link = GuardianLink::query()->firstOrFail();
        $this->assertSame(hash('sha256', explode('.', $token)[1]), $link->token_hash);
        $this->assertStringNotContainsString(explode('.', $token)[1], json_encode($link->getAttributes(), JSON_THROW_ON_ERROR));
        $this->assertSame('written_on_file', $link->consent_basis);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'guardian.link_created', 'resource_id' => $link->id]);

        $adult = $this->minor(19);
        $this->expectException(GuardianAccessRejected::class);
        $this->issue($adult);
    }

    public function test_staff_without_student_write_cannot_issue(): void
    {
        $student = $this->minor();
        $instructor = $this->instructor('X', true);

        $this->expectException(AuthorizationException::class);
        app(GuardianAccess::class)->issue($student, 'Majka', 'parent', 'in_person', null, $instructor->user, 30);
    }

    public function test_valid_token_shows_read_only_progress_without_full_surname_and_is_not_cacheable(): void
    {
        $student = $this->minor();
        $student->forceFill(['first_name' => 'Ana', 'last_name' => 'Petrovic'])->save();
        $token = $this->issue($student);

        $response = $this->get(route('guardian.view', ['token' => $token]));

        $response->assertOk()->assertSee('Ana P.')->assertDontSee('Petrovic');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'guardian.viewed']);
        $this->post(route('guardian.view', ['token' => $token]))->assertStatus(405);
    }

    public function test_guardian_view_shows_simulator_and_real_driving_summary_but_no_other_student_data(): void
    {
        $student = $this->minor();
        [$other] = $this->student();
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        foreach ([[$student, true, 300], [$student, false, 600], [$other, true, 3000]] as [$who, $passed, $seconds]) {
            SimulatorSession::create([
                'organization_id' => $this->org->id, 'student_id' => $who->id, 'scenario_id' => $scenario->id, 'client_session_id' => 'g-'.bin2hex(random_bytes(6)), 'source' => 'web',
                'scenario_key' => $scenario->key, 'scenario_version' => $scenario->version, 'ruleset_key' => $scenario->ruleset_key, 'ruleset_version' => $scenario->ruleset_version,
                'started_at' => now()->subMinutes(30), 'duration_s' => $seconds, 'points' => $passed ? 0 : 5, 'passed' => $passed, 'content_hash' => hash('sha256', (string) $seconds),
            ]);
        }
        $token = $this->issue($student);

        $this->get(route('guardian.view', ['token' => $token]))->assertOk()
            ->assertSee(__('simulator.portal.title'))
            ->assertSee(__('simulator.summary', ['sessions' => 2, 'passed' => 1, 'minutes' => 15]))
            ->assertSee(__('simulator.driving.summary', ['sessions' => 0, 'minutes' => 0, 'unsigned' => 0]));
    }

    public function test_unknown_expired_revoked_and_adult_tokens_all_return_the_same_404(): void
    {
        $student = $this->minor();
        $token = $this->issue($student);
        $secret = explode('.', $token)[1];

        $this->get(route('guardian.view', ['token' => $this->org->id.'.'.str_repeat('a', 40)]))->assertNotFound();
        $this->get(route('guardian.view', ['token' => 'nonsense']))->assertNotFound();

        $other = Organization::factory()->create();
        $this->get(route('guardian.view', ['token' => $other->id.'.'.$secret]))->assertNotFound();

        $this->selectOrganization($this->org->id);
        GuardianLink::query()->update(['expires_at' => now()->subMinute()]);
        $this->get(route('guardian.view', ['token' => $token]))->assertNotFound();

        GuardianLink::query()->update(['expires_at' => now()->addDay()]);
        $this->get(route('guardian.view', ['token' => $token]))->assertOk();
        app(GuardianAccess::class)->revokeAll($student, $this->staff());
        $this->get(route('guardian.view', ['token' => $token]))->assertNotFound();
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'guardian.link_revoked']);
    }

    public function test_link_stops_working_when_student_turns_eighteen(): void
    {
        $student = $this->minor(17);
        $token = $this->issue($student, 90);
        $student->forceFill(['date_of_birth' => now()->subYears(18)->subDay()])->save();

        $this->get(route('guardian.view', ['token' => $token]))->assertNotFound();
        $this->selectOrganization($this->org->id);
        $this->assertNotNull(GuardianLink::query()->firstOrFail()->revoked_at);
    }

    public function test_guardian_links_are_tenant_isolated_under_restricted_role(): void
    {
        $student = $this->minor();
        $this->issue($student);
        $mine = $this->org->id;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('guardian_links')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine]);

            return [$foreign, DB::table('guardian_links')->count()];
        });

        $this->assertSame([0, 1], $counts);
    }
}
