<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Simulator\ScenarioCatalog;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorSession;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/**
 * CF2-08: tok koji izvodi web klijent simulatora (repo autoskola-simulator, src/integration), od portala do rezultata:
 * pokretanje iz portala (#code=...&api=...) -> razmjena koda -> dodjele -> predaja sesije u klijentskom obliku (camelCase, ravno tijelo, contentHash) -> napredak.
 * Klijent je simuliran samo preko HTTP-a; nije zamjena za provjeru stvarnog preglednika.
 */
final class SimulatorClientFlowTest extends DatabaseTestCase
{
    use BuildsSchool;

    /** @return array<string, string> parametri iz fragmenta adrese koju portal predaje klijentu */
    private function launchFragment(): array
    {
        $this->school();
        [$student, , $user] = $this->student();
        $scenario = app(ScenarioCatalog::class)->find('001-stop-semafor');
        SimulatorAssignment::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $scenario->id, 'required_passes' => 1]);

        $this->actingAs($user);
        $html = html_entity_decode($this->post('/student/simulator/pokreni')->assertOk()->getContent() ?: '');
        $this->assertSame(1, preg_match('/#(code=[A-Za-z0-9]{40}&api=[^"\'\s<]+)/', $html, $m));
        parse_str($m[1], $params);
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        return array_map('strval', $params);
    }

    /** @return array<string, mixed> sesija kako je gradi `buildSessionPayload` u klijentu: sekunde u startedAt, zaokruzeno, bez studentId/stationId */
    private function clientPayload(string $scenarioVersion, string $rulesetVersion, array $violations = [], int $points = 0, bool $passed = true): array
    {
        $content = [
            'sessionId' => '3f8c2f6e-5b1d-4c0a-9d1e-'.bin2hex(random_bytes(6)), 'client' => 'web', 'scenarioId' => '001-stop-semafor', 'scenarioVersion' => $scenarioVersion,
            'rulesetId' => 'ilustrativni-b', 'rulesetVersion' => $rulesetVersion, 'startedAt' => now()->subMinutes(4)->format('Y-m-d\TH:i:s\Z'),
            'durationS' => 187.25, 'points' => $points, 'passed' => $passed, 'violations' => $violations,
        ];

        return $content + ['contentHash' => hash('sha256', json_encode($content, JSON_THROW_ON_ERROR))];
    }

    public function test_complete_web_client_flow_from_portal_launch_to_recorded_session(): void
    {
        $fragment = $this->launchFragment();
        $api = rawurldecode($fragment['api']);
        $this->assertSame(url('/simulator/v1'), $api);

        $token = $this->postJson($api.'/token/exchange', ['code' => $fragment['code']])->assertOk()->assertJsonPath('data.tokenType', 'Bearer')->json('data.token');
        $this->postJson($api.'/token/exchange', ['code' => $fragment['code']])->assertStatus(401);

        $assignment = $this->withToken($token)->getJson($api.'/assignments')->assertOk()->json('data.0');
        $this->assertSame('001-stop-semafor', $assignment['scenario']['id']);
        // Klijent uzima verzije iz dodjele (ne iz svoje kopije) i salje ih nazad.
        $payload = $this->clientPayload($assignment['scenario']['version'], $assignment['ruleset']['version'], [['type' => 'speeding', 't' => 61.5, 'z' => 140.2]], 3);

        $this->withToken($token)->postJson($api.'/sessions', $payload)->assertCreated()
            ->assertJsonPath('data.status', 'created')->assertJsonPath('data.passed', true)->assertJsonPath('data.adjusted', false);
        // Ponovni pokusaj iz offline reda: isti sadrzaj je duplikat (200), izmijenjen sadrzaj je odbijen (409).
        $this->withToken($token)->postJson($api.'/sessions', $payload)->assertOk()->assertJsonPath('data.status', 'duplicate');
        $this->withToken($token)->postJson($api.'/sessions', ['contentHash' => hash('sha256', 'izmijenjeno')] + $payload)->assertStatus(409);

        $this->assertSame(1, SimulatorSession::query()->count());
        $done = $this->withToken($token)->getJson($api.'/assignments')->assertOk()->json('data.0');
        $this->assertSame([1, true], [$done['passes'], $done['completed']]);
    }

    public function test_client_is_rejected_when_it_sends_an_unknown_ruleset_version_or_a_fabricated_pass(): void
    {
        $fragment = $this->launchFragment();
        $api = rawurldecode($fragment['api']);
        $token = $this->postJson($api.'/token/exchange', ['code' => $fragment['code']])->assertOk()->json('data.token');
        $assignment = $this->withToken($token)->getJson($api.'/assignments')->assertOk()->json('data.0');

        $this->withToken($token)->postJson($api.'/sessions', $this->clientPayload($assignment['scenario']['version'], '9.9.9'))->assertStatus(422)->assertJsonPath('errors.rulesetVersion.0', 'version_mismatch');
        // Pet bodova (prag) i klijent tvrdi "polozeno": server boduje sam i ispravlja.
        $violations = [['type' => 'speeding', 't' => 10.0, 'z' => 20.0], ['type' => 'speeding', 't' => 30.0, 'z' => 60.0]];
        $this->withToken($token)->postJson($api.'/sessions', $this->clientPayload($assignment['scenario']['version'], $assignment['ruleset']['version'], $violations, 0, true))
            ->assertCreated()->assertJsonPath('data.passed', false)->assertJsonPath('data.adjusted', true);
    }
}
