<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Driving\DrivingLog;
use App\Domain\Simulator\ScenarioCatalog;
use App\Domain\Simulator\SimulatorInsights;
use App\Models\DrivingSession;
use App\Models\LearningLesson;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorScenario;
use App\Models\SimulatorSession;
use App\Models\SimulatorViolation;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsLearning;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class SimulatorPortalTest extends DatabaseTestCase
{
    use BuildsLearning, BuildsSchool;

    /** @param list<string> $types */
    private function makeSession(Student $student, bool $passed, array $types = [], ?string $at = null): SimulatorSession
    {
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        $session = SimulatorSession::create([
            'organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $scenario->id, 'client_session_id' => 's-'.Str::random(12), 'source' => 'web',
            'scenario_key' => $scenario->key, 'scenario_version' => $scenario->version, 'ruleset_key' => $scenario->ruleset_key, 'ruleset_version' => $scenario->ruleset_version,
            'started_at' => $at ?? now()->subMinutes(10), 'duration_s' => 300, 'points' => $passed ? 0 : 5, 'passed' => $passed, 'content_hash' => hash('sha256', Str::random(8)),
        ]);
        foreach ($types as $i => $type) {
            SimulatorViolation::create(['organization_id' => $this->org->id, 'session_id' => $session->id, 'type' => $type, 't_s' => 10 + $i, 'points' => 1]);
        }

        return $session;
    }

    public function test_portal_page_launches_web_simulator_with_single_use_code_and_strict_frame_csp(): void
    {
        $this->school();
        [, , $user] = $this->student();
        $this->actingAs($user);

        $this->get('/student/simulator')->assertOk()->assertSee(__('simulator.portal.start'))->assertDontSee('<iframe', false);
        $response = $this->post('/student/simulator/pokreni')->assertOk();
        $response->assertSee('<iframe', false)->assertSee('/simulator/index.html#code=', false);
        $this->assertStringContainsString("frame-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        preg_match('/#code=([A-Za-z0-9]{40})/', $response->getContent(), $m);
        $this->assertNotEmpty($m);
        $this->flushHeaders();
        $this->postJson('/simulator/v1/token/exchange', ['code' => $m[1]])->assertOk();
        $this->postJson('/simulator/v1/token/exchange', ['code' => $m[1]])->assertStatus(401);
    }

    public function test_frame_source_comes_only_from_configuration_and_never_allows_plain_http(): void
    {
        $this->school();
        [, , $user] = $this->student();
        $this->actingAs($user);

        config(['simulator.web_url' => 'https://sim.vozacka.net/app/index.html']);
        $this->assertStringContainsString('frame-src https://sim.vozacka.net', (string) $this->post('/student/simulator/pokreni')->headers->get('Content-Security-Policy'));

        config(['simulator.web_url' => 'http://evil.example/x']);
        $this->assertStringContainsString("frame-src 'none'", (string) $this->post('/student/simulator/pokreni')->headers->get('Content-Security-Policy'));
    }

    public function test_portal_shows_own_sessions_violations_and_recommends_intersections(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        [$other] = $this->student();
        $this->makeSession($student, false, ['red_light', 'stop_not_made']);
        $this->makeSession($student, true, ['red_light']);
        $this->makeSession($other, false, ['speeding']);

        $reco = app(SimulatorInsights::class)->recommendations($student);
        $this->assertSame(['intersections', 3], [$reco[0]['topic'], $reco[0]['count']]);
        $this->assertSame('001-stop-semafor', $reco[0]['scenario']['id']);
        $this->assertSame([], app(SimulatorInsights::class)->recommendations($other));

        $summary = app(SimulatorInsights::class)->summary($student);
        $this->assertSame([2, 1, 50, 10], [$summary['sessions'], $summary['passed'], $summary['pass_rate'], $summary['minutes']]);
        $this->assertSame('red_light', $summary['top_violations'][0]['type']);

        $this->actingAs($user)->get('/student/simulator')->assertOk()
            ->assertSee(__('simulator.reco.intersections'))->assertSee(__('simulator.violation.red_light'))->assertSee('<svg class="sim-chart"', false);
    }

    public function test_recommendation_links_the_learning_lesson_only_when_its_slug_is_published_for_the_student(): void
    {
        $this->school();
        [$student, $enrollment, $user] = $this->student();
        $this->makeSession($student, false, ['red_light', 'stop_not_made', 'red_light']);
        $insights = app(SimulatorInsights::class);

        $this->assertNull($insights->recommendations($student)[0]['lesson'], 'bez objavljene teme nema veze');

        $course = $this->publishedCourse($this->org, 'kurs-sim', 'B', 1);
        $lesson = LearningLesson::query()->where('course_id', $course->id)->firstOrFail();
        $this->assertNull($insights->recommendations($student)[0]['lesson'], 'slug se ne poklapa');

        $lesson->forceFill(['slug' => 'raskrsnice-kruzni-tok-semafor'])->save();
        $reco = $insights->recommendations($student)[0];
        $this->assertSame(['id' => $lesson->id, 'slug' => 'raskrsnice-kruzni-tok-semafor', 'title' => $lesson->title], $reco['lesson']);
        $this->actingAs($user)->get('/student/simulator')->assertOk()->assertSee(route('student.learning.lesson', ['lesson' => $lesson->id]), false);

        // slug iz pravila skupa pravila ima prednost pred zadanom mapom
        $other = LearningLesson::withoutGlobalScopes()->create(['organization_id' => $this->org->id, 'course_id' => $course->id, 'slug' => 'moja-tema', 'title' => 'Moja tema', 'status' => 'published',
            'blocks' => [['type' => 'text', 'data' => ['body' => 'x']]], 'published_at' => now(), 'reviewed_by' => $lesson->reviewed_by, 'reviewed_at' => now()]);
        $scenario = SimulatorScenario::query()->where('organization_id', $this->org->id)->where('key', '001-stop-semafor')->firstOrFail();
        $rules = $scenario->violation_rules;
        $rules['red_light']['lesson'] = 'moja-tema';
        $scenario->forceFill(['violation_rules' => $rules])->save();
        $this->assertSame($other->id, $insights->recommendations($student)[0]['lesson']['id'] ?? null);
        $this->assertArrayNotHasKey('lesson', (array) ScenarioCatalog::payload($scenario->fresh())['ruleset']['violations']->red_light, 'ugovor v1 ne nosi vezu sa temom');
    }

    public function test_assignment_progress_counts_only_passes_since_assignment(): void
    {
        $this->school();
        [$student] = $this->student();
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        $this->makeSession($student, true, [], now()->subDay()->toDateTimeString());
        SimulatorAssignment::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $scenario->id, 'required_passes' => 2]);
        DB::table('simulator_sessions')->update(['received_at' => now()->subDays(2)]);
        $this->makeSession($student, true);

        $rows = app(SimulatorInsights::class)->assignments($student);
        $this->assertSame([1, false], [$rows[0]['passes'], $rows[0]['completed']]);
        $this->makeSession($student, true);
        $this->assertTrue(app(SimulatorInsights::class)->assignments($student)[0]['completed']);
    }

    public function test_driving_log_is_signed_by_instructor_then_confirmed_by_the_student_only(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        [, , $otherUser] = $this->student();
        $instructorUser = $this->staff('instructor');
        $session = DrivingSession::create([
            'organization_id' => $this->org->id, 'student_id' => $student->id, 'driven_on' => today(), 'duration_minutes' => 60,
            'skill_ratings' => ['observation' => 4, 'parking' => 9, 'nepoznato' => 3, 'priority' => 2], 'topics' => ['city', 'bogus'], 'notes' => 'Dobro osmatranje.',
        ]);
        $this->assertSame(['observation' => 4, 'priority' => 2], $session->skill_ratings);
        $this->assertSame(['city'], $session->topics);
        $this->assertSame(3.0, $session->averageRating());

        $this->actingAs($user)->post('/student/simulator/voznja/'.$session->id.'/potvrda')->assertStatus(422);
        app(DrivingLog::class)->signAsInstructor($session, $instructorUser);
        $session->refresh();
        $this->assertTrue($session->isSigned());
        $this->assertSame(app(DrivingLog::class)->digest($session), $session->signature_hash);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'driving_session.instructor_signed', 'resource_id' => $session->id]);

        $this->actingAs($otherUser)->post('/student/simulator/voznja/'.$session->id.'/potvrda')->assertNotFound();
        $this->actingAs($user)->get('/student/simulator')->assertOk()->assertSee(__('simulator.driving.confirm'));
        $this->post('/student/simulator/voznja/'.$session->id.'/potvrda')->assertRedirect(route('student.simulator.index'));
        $this->assertNotNull($session->fresh()->student_signed_at);
        $this->assertFalse(Gate::forUser($instructorUser)->allows('update', $session->fresh()), 'signed record is immutable');
    }
}
