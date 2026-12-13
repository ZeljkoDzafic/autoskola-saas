<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Simulator\CatalogImporter;
use App\Domain\Simulator\CatalogSource;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorScenario;
use App\Models\SimulatorScenarioVersion;
use App\Models\SimulatorSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/** Katalog simulatora iz zajednickog izvora (kopija shared/ iz repoa simulatora): verzije, validacija i server-side bodovanje svih tipova prekrsaja ruleseta v1. */
final class SimulatorCatalogTest extends DatabaseTestCase
{
    use BuildsSchool;

    private const string SEED = __DIR__.'/../../../database/simulator-catalog';

    /** @return array<string, array{0: string}> 13 scenarija ruleseta v1 */
    public static function scenarioKeys(): array
    {
        $out = [];
        foreach (array_keys((new CatalogSource(self::SEED))->releases()) as $key) {
            $out[$key] = [$key];
        }

        return $out;
    }

    /** @return array{0: User, 1: Student} */
    private function studentUser(): array
    {
        $this->school();
        [$student, , $user] = $this->student();
        $this->flushHeaders();
        $this->withToken($user->createToken('sim', ['simulator'])->plainTextToken);

        return [$user, $student];
    }

    /** @param array<string, mixed> $over */
    private function payload(string $key, array $over = []): array
    {
        $release = (new CatalogSource(self::SEED))->current($key);

        return $over + [
            'sessionId' => 'cat-'.bin2hex(random_bytes(8)), 'client' => 'web', 'scenarioId' => $key, 'scenarioVersion' => $release['version'],
            'rulesetId' => $release['ruleset_key'], 'rulesetVersion' => $release['ruleset_version'], 'startedAt' => now()->subMinutes(5)->toIso8601String(), 'durationS' => 200,
            'points' => 0, 'passed' => true, 'contentHash' => hash('sha256', random_bytes(8)), 'violations' => [],
        ];
    }

    public function test_seed_is_the_shared_catalog_with_a_verifiable_source(): void
    {
        $source = new CatalogSource(self::SEED);
        $manifest = $source->manifest();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $manifest['source']['commit']);
        $this->assertSame('ZeljkoDzafic/autoskola-simulator', $manifest['source']['repo']);

        $releases = $source->releases();
        $this->assertCount(13, $releases);
        foreach ($releases as $key => $list) {
            $this->assertSame('1.0.0', $list[0]['version'], $key);
            $this->assertSame(['ilustrativni-b', '1.0.0', 5], [$list[0]['ruleset_key'], $list[0]['ruleset_version'], $list[0]['fail_at_points']], $key);
            $this->assertCount(23, $list[0]['violation_rules'], $key);
        }
        // Starije izdanje (v0) je zadrzano za stare klijente.
        $this->assertCount(2, $releases['001-stop-semafor']);
        $this->assertSame(['0.1.0', '0.1.0', 4], [$releases['001-stop-semafor'][1]['version'], $releases['001-stop-semafor'][1]['ruleset_version'], count($releases['001-stop-semafor'][1]['violation_rules'])]);
    }

    public function test_every_listed_file_matches_its_checksum_and_edits_are_detected(): void
    {
        $tmp = sys_get_temp_dir().'/cat-'.bin2hex(random_bytes(4));
        File::copyDirectory(self::SEED, $tmp);
        try {
            $this->assertCount(13, (new CatalogSource($tmp))->releases());
            file_put_contents($tmp.'/rulesets/ilustrativni-b.v1.json', str_replace('"points": 3', '"points": 1', (string) file_get_contents($tmp.'/rulesets/ilustrativni-b.v1.json')));
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('checksum');
            (new CatalogSource($tmp))->releases();
        } finally {
            File::deleteDirectory($tmp);
        }
    }

    public function test_importer_copies_verbatim_writes_a_manifest_and_validates(): void
    {
        $shared = sys_get_temp_dir().'/shared-'.bin2hex(random_bytes(4));
        $target = sys_get_temp_dir().'/target-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($shared.'/scenarios');
        File::ensureDirectoryExists($shared.'/rulesets');
        File::ensureDirectoryExists($target);
        copy(self::SEED.'/scenario-meta.json', $target.'/scenario-meta.json');
        copy(self::SEED.'/scenarios/002-osnove.v1.json', $shared.'/scenarios/002-osnove.v1.json');
        copy(self::SEED.'/rulesets/ilustrativni-b.v1.json', $shared.'/rulesets/ilustrativni-b.v1.json');
        try {
            $result = (new CatalogImporter)->import($shared, $target, 'owner/sim', 'abcdef1234567');
            $this->assertSame(2, $result['files']);
            $this->assertSame(file_get_contents($shared.'/scenarios/002-osnove.v1.json'), file_get_contents($target.'/scenarios/002-osnove.v1.json'));
            $source = new CatalogSource($target);
            $this->assertSame('abcdef1234567', $source->manifest()['source']['commit']);
            $this->assertSame(['002-osnove'], array_keys($source->releases()));
        } finally {
            File::deleteDirectory($shared);
            File::deleteDirectory($target);
        }
    }

    public function test_invalid_ruleset_and_missing_meta_are_rejected(): void
    {
        $build = function (callable $mutate): string {
            $shared = sys_get_temp_dir().'/bad-'.bin2hex(random_bytes(4));
            $target = $shared.'-t';
            File::ensureDirectoryExists($shared.'/scenarios');
            File::ensureDirectoryExists($shared.'/rulesets');
            File::ensureDirectoryExists($target);
            copy(self::SEED.'/scenario-meta.json', $target.'/scenario-meta.json');
            copy(self::SEED.'/scenarios/002-osnove.v1.json', $shared.'/scenarios/002-osnove.v1.json');
            $ruleset = json_decode((string) file_get_contents(self::SEED.'/rulesets/ilustrativni-b.v1.json'), true);
            $ruleset = $mutate($ruleset);
            file_put_contents($shared.'/rulesets/ilustrativni-b.v1.json', json_encode($ruleset));
            (new CatalogImporter)->import($shared, $target, 'o/s', 'abcdef1');
            File::deleteDirectory($shared);

            return $target;
        };

        foreach ([
            'failAtPoints' => fn (array $r): array => array_replace_recursive($r, ['params' => ['failAtPoints' => 0]]),
            'points' => function (array $r): array {
                $r['violations']['speeding']['points'] = -1;

                return $r;
            },
            'critical' => function (array $r): array {
                $r['violations']['speeding']['critical'] = 'yes';

                return $r;
            },
        ] as $name => $mutate) {
            $target = $build($mutate);
            try {
                (new CatalogSource($target))->releases();
                $this->fail("Invalid ruleset ({$name}) was accepted.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            } finally {
                File::deleteDirectory($target);
            }
        }
    }

    #[DataProvider('scenarioKeys')]
    public function test_a_session_for_every_scenario_and_ruleset_v1_passes_server_validation(string $key): void
    {
        $this->studentUser();

        $this->postJson('/simulator/v1/sessions', $this->payload($key))->assertCreated()->assertJsonPath('data.passed', true)->assertJsonPath('data.points', 0)->assertJsonPath('data.adjusted', false);

        $session = SimulatorSession::query()->where('scenario_key', $key)->firstOrFail();
        $this->assertSame(['1.0.0', 'ilustrativni-b', '1.0.0'], [$session->scenario_version, $session->ruleset_key, $session->ruleset_version]);
    }

    public function test_all_23_violation_types_of_ruleset_v1_are_accepted_and_scored_from_the_ruleset(): void
    {
        $this->studentUser();
        $ruleset = json_decode((string) file_get_contents(self::SEED.'/rulesets/ilustrativni-b.v1.json'), true)['violations'];
        $this->assertCount(23, $ruleset);

        $violations = [];
        foreach (array_keys($ruleset) as $i => $type) {
            $violations[] = ['type' => $type, 't' => 1 + $i, 'z' => 10.5 + $i];
        }
        $expected = array_sum(array_column($ruleset, 'points'));

        $this->postJson('/simulator/v1/sessions', $this->payload('013-pretjecanje', ['points' => 0, 'passed' => true, 'violations' => $violations]))
            ->assertCreated()->assertJsonPath('data.points', $expected)->assertJsonPath('data.passed', false)->assertJsonPath('data.adjusted', true);
        $this->assertSame(23, SimulatorSession::query()->firstOrFail()->violations()->count());
    }

    public function test_threshold_and_critical_flag_decide_passed_for_each_type(): void
    {
        $this->studentUser();
        $ruleset = json_decode((string) file_get_contents(self::SEED.'/rulesets/ilustrativni-b.v1.json'), true)['violations'];

        foreach ($ruleset as $type => $rule) {
            $points = $rule['points'];
            $shouldPass = ! $rule['critical'] && $points < 5;
            $response = $this->postJson('/simulator/v1/sessions', $this->payload('002-osnove', ['points' => $points, 'passed' => $shouldPass, 'violations' => [['type' => $type, 't' => 5]]]));
            $response->assertCreated()->assertJsonPath('data.points', $points)->assertJsonPath('data.passed', $shouldPass)->assertJsonPath('data.adjusted', false);
        }

        // Prag: 3 + 2 = 5 bodova pada, 3 + 1 = 4 prolazi (bez kriticnog).
        $this->postJson('/simulator/v1/sessions', $this->payload('002-osnove', ['points' => 4, 'passed' => true, 'violations' => [['type' => 'speeding', 't' => 1], ['type' => 'engine_stall', 't' => 2]]]))->assertCreated()->assertJsonPath('data.passed', true);
        $this->postJson('/simulator/v1/sessions', $this->payload('002-osnove', ['points' => 5, 'passed' => true, 'violations' => [['type' => 'speeding', 't' => 1], ['type' => 'off_road', 't' => 2]]]))->assertCreated()->assertJsonPath('data.passed', false)->assertJsonPath('data.adjusted', true);
    }

    public function test_a_critical_violation_fails_even_below_the_point_threshold(): void
    {
        $this->studentUser();
        $scenario = app(ScenarioCatalog::class)->find('002-osnove');
        $rules = $scenario->violation_rules;
        $rules['speeding'] = ['points' => 1, 'critical' => true]; // skolska izmjena: kriticno, ali samo 1 bod
        $scenario->update(['violation_rules' => $rules, 'version' => '1.0.0']);
        // Red je izmijenjen, ali verzija ista: server ga koristi kakav jest.
        $this->postJson('/simulator/v1/sessions', $this->payload('002-osnove', ['points' => 1, 'passed' => true, 'violations' => [['type' => 'speeding', 't' => 1]]]))
            ->assertCreated()->assertJsonPath('data.points', 1)->assertJsonPath('data.passed', false)->assertJsonPath('data.adjusted', true);
    }

    public function test_client_claiming_a_failed_run_is_respected(): void
    {
        $this->studentUser();
        // Prekinuta voznja bez prekrsaja: klijent kaze passed=false (nije zavrsena); server ne smije to "popraviti" u prolaz.
        $this->postJson('/simulator/v1/sessions', $this->payload('002-osnove', ['passed' => false]))->assertCreated()->assertJsonPath('data.passed', false)->assertJsonPath('data.adjusted', false);
    }

    public function test_older_ruleset_version_is_still_accepted_and_scored_by_its_own_rules(): void
    {
        $this->studentUser();
        $legacy = ['scenarioVersion' => '0.1.0', 'rulesetVersion' => '0.1.0'];

        // v0: STOP 5 bodova, speeding 3; pad na pragu 5.
        $this->postJson('/simulator/v1/sessions', $this->payload('001-stop-semafor', $legacy + ['points' => 3, 'passed' => true, 'violations' => [['type' => 'speeding', 't' => 61.5]]]))
            ->assertCreated()->assertJsonPath('data.points', 3)->assertJsonPath('data.passed', true);
        $session = SimulatorSession::query()->firstOrFail();
        $this->assertSame(['0.1.0', '0.1.0'], [$session->scenario_version, $session->ruleset_version]);
        // Tip koji v0 ne poznaje je unknown_type za v0, a v1 ga poznaje.
        $unknown = $this->postJson('/simulator/v1/sessions', $this->payload('001-stop-semafor', $legacy + ['violations' => [['type' => 'pedestrian_hit', 't' => 1]]]))->assertStatus(422)->json('errors');
        $this->assertSame(['unknown_type'], $unknown['violations.0.type']);
        $this->postJson('/simulator/v1/sessions', $this->payload('001-stop-semafor', ['violations' => [['type' => 'pedestrian_hit', 't' => 1]], 'passed' => false, 'points' => 10]))->assertCreated()->assertJsonPath('data.points', 10);
        // Nepoznata verzija (nije ni trenutna ni zabiljezena) ostaje version_mismatch.
        $this->postJson('/simulator/v1/sessions', $this->payload('001-stop-semafor', ['scenarioVersion' => '2.0.0']))->assertStatus(422)->assertJsonPath('errors.rulesetVersion.0', 'version_mismatch');
        $this->postJson('/simulator/v1/sessions', $this->payload('002-osnove', ['rulesetVersion' => '0.1.0']))->assertStatus(422)->assertJsonPath('errors.rulesetVersion.0', 'version_mismatch');
        // Ruleset v0 uz scenarij v1 (mijesanje izdanja) je takodje odbijen.
        $this->postJson('/simulator/v1/sessions', $this->payload('001-stop-semafor', ['rulesetVersion' => '0.1.0']))->assertStatus(422);
    }

    public function test_school_with_the_v0_catalog_is_upgraded_in_place_and_keeps_assignments_and_old_sessions(): void
    {
        $this->school();
        $v0 = (new CatalogSource(self::SEED))->releases()['001-stop-semafor'][1];
        $old = SimulatorScenario::create(['organization_id' => $this->org->id, 'is_active' => true] + array_intersect_key($v0, array_flip(['key', 'version', 'title', 'category', 'difficulty', 'description', 'ruleset_key', 'ruleset_version', 'ruleset_official', 'fail_at_points', 'violation_rules'])));
        [$student, , $user] = $this->student();
        $assignment = SimulatorAssignment::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'scenario_id' => $old->id, 'required_passes' => 1]);

        app(ScenarioCatalog::class)->ensureDefaults();

        $upgraded = SimulatorScenario::query()->where('key', '001-stop-semafor')->firstOrFail();
        $this->assertSame([$old->id, '1.0.0', '1.0.0', 23], [$upgraded->id, $upgraded->version, $upgraded->ruleset_version, count($upgraded->violation_rules)]);
        $this->assertSame(13, SimulatorScenario::query()->count());
        $this->assertSame(1, SimulatorScenarioVersion::query()->count());
        $this->assertSame('0.1.0', SimulatorScenarioVersion::query()->firstOrFail()->ruleset_version);
        $this->assertSame($upgraded->id, $assignment->fresh()->scenario_id);

        // Idempotentno: ponovno ucitavanje nista ne mijenja.
        app(ScenarioCatalog::class)->ensureDefaults();
        $this->assertSame([13, 1], [SimulatorScenario::query()->count(), SimulatorScenarioVersion::query()->count()]);

        // Stari klijent jos salje v0 i dodjela broji prolaz.
        $this->flushHeaders();
        $this->withToken($user->createToken('sim', ['simulator'])->plainTextToken);
        $this->postJson('/simulator/v1/sessions', $this->payload('001-stop-semafor', ['scenarioVersion' => '0.1.0', 'rulesetVersion' => '0.1.0']))->assertCreated();
        $this->getJson('/simulator/v1/assignments')->assertJsonPath('data.0.passes', 1)->assertJsonPath('data.0.ruleset.version', '1.0.0')->assertJsonPath('data.0.ruleset.failAtPoints', 5);
    }

    public function test_a_school_customised_row_with_an_unknown_version_is_not_overwritten(): void
    {
        $this->school();
        SimulatorScenario::create(['organization_id' => $this->org->id, 'key' => '002-osnove', 'version' => '9.9.9-skola', 'title' => 'Skolski', 'category' => 'basics', 'difficulty' => 1,
            'ruleset_key' => 'skola', 'ruleset_version' => '9', 'fail_at_points' => 3, 'violation_rules' => ['speeding' => ['points' => 3, 'critical' => false]]]);

        app(ScenarioCatalog::class)->ensureDefaults();

        $row = SimulatorScenario::query()->where('key', '002-osnove')->firstOrFail();
        $this->assertSame(['Skolski', '9.9.9-skola', 3], [$row->title, $row->version, $row->fail_at_points]);
        $this->assertSame(13, SimulatorScenario::query()->count());
    }

    public function test_catalog_load_command_validates_and_loads_every_active_school(): void
    {
        $this->school();
        $this->artisan('simulator:catalog-load', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, SimulatorScenario::query()->count());

        $this->artisan('simulator:catalog-load', ['--organization' => $this->org->id])->assertSuccessful();
        $this->assertSame([13, 1], [SimulatorScenario::query()->count(), SimulatorScenarioVersion::query()->count()]);
    }

    public function test_portal_launch_hands_the_client_the_api_address(): void
    {
        $this->school();
        [, , $user] = $this->student();
        $this->actingAs($user);
        $response = $this->post('/student/simulator/pokreni')->assertOk();
        $this->assertMatchesRegularExpression('/#code=[A-Za-z0-9]{40}&amp;api='.preg_quote(rawurlencode(url('/simulator/v1')), '/').'/', $response->getContent());
    }
}
