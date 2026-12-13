<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Simulator\BuildPublisher;
use App\Domain\Simulator\CatalogSource;
use App\Models\SimulatorSession;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;
use ZipArchive;

final class SimulatorBuildTest extends DatabaseTestCase
{
    use BuildsSchool;

    private string $root;

    private string $work;

    protected function setUp(): void
    {
        parent::setUp();
        $this->work = sys_get_temp_dir().'/simtest-'.Str::random(8);
        $this->root = $this->work.'/public-simulator';
        mkdir($this->work.'/src', 0755, true);
        config(['simulator.builds_path' => $this->root]);
    }

    protected function tearDown(): void
    {
        $rm = static function (string $p) use (&$rm): void {
            if (is_dir($p)) {
                foreach (scandir($p) ?: [] as $n) {
                    if ($n !== '.' && $n !== '..') {
                        $rm($p.'/'.$n);
                    }
                }
                rmdir($p);
            } elseif (file_exists($p)) {
                unlink($p);
            }
        };
        $rm($this->work);
        parent::tearDown();
    }

    /** Pravi build kakav pravi `npm run build` simulatora: index.html, hash-ovani assets i manifest.json iz stvarnog kataloga servera. */
    private function build(string $version = '1.0.0', string $html = '<!doctype html><script type="module" src="./assets/index-ABCDEF12.js"></script>', ?callable $mutate = null): string
    {
        $dir = $this->work.'/src/'.$version.'-'.Str::random(4);
        mkdir($dir.'/assets', 0755, true);
        file_put_contents($dir.'/index.html', $html);
        file_put_contents($dir.'/assets/index-ABCDEF12.js', 'console.log("sim '.$version.'")');
        $scenarios = [];
        $rulesets = [];
        foreach (app(CatalogSource::class)->releases() as $key => $list) {
            $scenarios[$key] = $list[0]['version'];
            $rulesets[$list[0]['ruleset_key']] = $list[0]['ruleset_version'];
        }
        $files = [];
        foreach (['index.html', 'assets/index-ABCDEF12.js'] as $rel) {
            $files[$rel] = ['sha256' => hash_file('sha256', $dir.'/'.$rel), 'size' => filesize($dir.'/'.$rel)];
        }
        $manifest = ['name' => 'vozacka-simulator-web', 'version' => $version, 'commit' => 'abc', 'protocol' => 'vozacka-api-v1', 'entry' => 'index.html', 'rulesets' => $rulesets, 'scenarios' => $scenarios, 'files' => $files];
        if ($mutate !== null) {
            $manifest = $mutate($manifest, $dir);
        }
        file_put_contents($dir.'/manifest.json', json_encode($manifest));

        return $dir;
    }

    private function zip(string $dir, string $name = 'b.zip'): string
    {
        $path = $this->work.'/'.$name;
        $z = new ZipArchive;
        $z->open($path, ZipArchive::CREATE);
        foreach (['index.html', 'manifest.json', 'assets/index-ABCDEF12.js'] as $rel) {
            $z->addFile($dir.'/'.$rel, $rel);
        }
        $z->close();

        return $path;
    }

    private function publisher(): BuildPublisher
    {
        return app(BuildPublisher::class);
    }

    public function test_publish_from_directory_sets_pointer_and_keeps_the_manifest(): void
    {
        $out = $this->publisher()->publish($this->build('1.0.0'));

        $this->assertSame('1.0.0', $out['version']);
        $this->assertSame('1.0.0', $this->publisher()->current());
        $this->assertFileExists($this->root.'/1.0.0/index.html');
        $this->assertFileExists($this->root.'/1.0.0/manifest.json');
        $this->assertSame('/simulator-app/index.html', $this->publisher()->webUrl());
    }

    public function test_zip_is_verified_by_sha256_and_unsafe_archives_are_rejected(): void
    {
        $zip = $this->zip($this->build('1.0.0'));
        $sha = hash_file('sha256', $zip);

        try {
            $this->publisher()->publish($zip, str_repeat('0', 64));
            $this->fail('A wrong checksum must be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('SHA-256', $e->getMessage());
        }
        try {
            $this->publisher()->publish($zip);
            $this->fail('A checksum is required for a zip.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('--sha256', $e->getMessage());
        }
        $this->assertNull($this->publisher()->current());

        // .sha256 pored zip-a (isti format kao `sha256sum`)
        file_put_contents($zip.'.sha256', $sha.'  b.zip');
        $this->assertSame('1.0.0', $this->publisher()->publish($zip)['version']);

        $evil = $this->work.'/evil.zip';
        $z = new ZipArchive;
        $z->open($evil, ZipArchive::CREATE);
        $z->addFromString('../escape.txt', 'x');
        $z->close();
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsafe path');
        $this->publisher()->publish($evil, hash_file('sha256', $evil));
    }

    public function test_manifest_tampering_inline_scripts_and_incompatible_versions_are_rejected(): void
    {
        $cases = [
            'file edited after the manifest was written' => [fn () => tap($this->build('1.0.1'), fn (string $d) => file_put_contents($d.'/assets/index-ABCDEF12.js', 'evil')), 'does not match the manifest'],
            'inline script' => [fn () => $this->build('1.0.2', '<!doctype html><script>alert(1)</script>'), 'inline script'],
            'extra file' => [fn () => tap($this->build('1.0.3'), fn (string $d) => file_put_contents($d.'/extra.js', '1')), 'not in the manifest'],
            'wrong protocol' => [fn () => $this->build('1.0.4', mutate: fn (array $m) => ['protocol' => 'vozacka-api-v2'] + $m), 'protocol'],
            'ruleset version the server does not know' => [fn () => $this->build('1.0.5', mutate: function (array $m) {
                $m['rulesets'] = array_map(static fn () => '9.9.9', $m['rulesets']);

                return $m;
            }), 'Incompatible'],
            'unknown scenario' => [fn () => $this->build('1.0.6', mutate: function (array $m) {
                $m['scenarios']['999-nepoznat'] = '1.0.0';

                return $m;
            }), 'does not know scenario'],
        ];
        foreach ($cases as $name => [$make, $needle]) {
            try {
                $this->publisher()->publish($make());
                $this->fail("Must be rejected: {$name}");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString($needle, $e->getMessage(), $name);
            }
        }
        $this->assertNull($this->publisher()->current());
        $this->assertSame([], $this->publisher()->versions());
    }

    public function test_keeps_two_previous_versions_and_rolls_back(): void
    {
        foreach (['1.0.0', '1.0.1', '1.0.2', '1.0.3'] as $i => $v) {
            $this->publisher()->publish($this->build($v));
            // vrijeme objave mora biti razlicito (sortiranje po .published)
            file_put_contents($this->root.'/'.$v.'/.published', (string) (1000 + $i));
        }
        $this->assertSame('1.0.3', $this->publisher()->current());
        $this->assertSame(['1.0.3', '1.0.2', '1.0.1'], $this->publisher()->versions());
        $this->assertDirectoryDoesNotExist($this->root.'/1.0.0');

        $this->assertSame('1.0.2', $this->publisher()->rollback());
        $this->assertSame('1.0.2', $this->publisher()->current());

        $this->expectException(InvalidArgumentException::class);
        $this->publisher()->publish($this->build('1.0.2')); // vec objavljena
    }

    public function test_artisan_command_publishes_and_reports_failures(): void
    {
        $this->artisan('simulator:publish-build', ['path' => $this->build('1.2.0')])->assertSuccessful();
        $this->assertSame('1.2.0', $this->publisher()->current());
        $this->artisan('simulator:publish-build', ['path' => $this->build('1.2.1', mutate: fn (array $m) => ['protocol' => 'x'] + $m)])->assertFailed();
        $this->assertSame('1.2.0', $this->publisher()->current());
        $this->artisan('simulator:publish-build', ['--rollback' => true])->assertFailed(); // nema prethodne
    }

    public function test_app_route_serves_index_and_assets_with_correct_headers(): void
    {
        $this->get('/simulator-app/index.html')->assertNotFound(); // nista objavljeno

        $this->publisher()->publish($this->build('1.0.0'));

        $index = $this->get('/simulator-app/index.html')->assertOk();
        $this->assertSame('SAMEORIGIN', $index->headers->get('X-Frame-Options'));
        $csp = (string) $index->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertStringContainsString('no-cache', (string) $index->headers->get('Cache-Control'));
        $this->assertStringContainsString('text/html', (string) $index->headers->get('Content-Type'));
        $this->assertSame('nosniff', $index->headers->get('X-Content-Type-Options'));

        $asset = $this->get('/simulator-app/assets/index-ABCDEF12.js')->assertOk();
        $cache = (string) $asset->headers->get('Cache-Control');
        foreach (['public', 'immutable', 'max-age=31536000'] as $part) {
            $this->assertStringContainsString($part, $cache);
        }
        $this->assertStringContainsString('text/javascript', (string) $asset->headers->get('Content-Type'));
        $this->assertSame('SAMEORIGIN', $asset->headers->get('X-Frame-Options'));

        $this->get('/simulator-app/manifest.json')->assertOk()->assertHeader('Cache-Control', 'no-cache, public');
        $this->get('/simulator-app/')->assertOk(); // zadano index.html
        $this->get('/simulator-app/nope.js')->assertNotFound();
        $this->get('/simulator-app/..%2f..%2f.env')->assertNotFound();
        $this->get('/simulator-app/.published')->assertNotFound();
        // ostatak aplikacije se i dalje ne smije uokviriti
        $this->get('/')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_portal_loads_the_current_build_and_issues_a_fresh_code_on_token_expiry(): void
    {
        $this->school();
        [, , $user] = $this->student();
        $this->actingAs($user);
        $this->publisher()->publish($this->build('1.0.0'));

        $response = $this->post('/student/simulator/pokreni')->assertOk();
        $response->assertSee('/simulator-app/index.html#code=', false)->assertSee('parent_origin=', false)->assertSee('allowfullscreen', false)->assertSee('token_expired', false);
        $this->assertStringContainsString("frame-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));

        $fresh = $this->postJson('/student/simulator/kod')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{40}$/', $fresh['code']);
        $this->flushHeaders();
        $this->postJson('/simulator/v1/token/exchange', ['code' => $fresh['code']])->assertOk();
    }

    /** End-to-end: portal generise kod, klijent razmjenjuje kod, dohvata zadatke, salje sesiju, rezultat se vidi u portalu. */
    public function test_end_to_end_portal_code_token_assignments_session_and_result_in_portal(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        $this->actingAs($user);
        $html = $this->post('/student/simulator/pokreni')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/#code=([A-Za-z0-9]{40})&amp;api=([^&"]+)/', (string) $html, $m));
        $code = $m[1];
        $this->assertStringContainsString('simulator%2Fv1', $m[2]);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $ex = $this->postJson('/simulator/v1/token/exchange', ['code' => $code])->assertOk()->json('data');
        $auth = ['Authorization' => 'Bearer '.$ex['token'], 'X-Organization-ID' => $ex['organizationId']];

        $this->withHeaders($auth)->getJson('/simulator/v1/assignments')->assertOk();
        $payload = [
            'sessionId' => (string) Str::uuid(), 'client' => 'web', 'scenarioId' => '001-stop-semafor', 'scenarioVersion' => '1.0.0',
            'rulesetId' => 'ilustrativni-b', 'rulesetVersion' => '1.0.0', 'startedAt' => now()->subMinutes(3)->toIso8601String(), 'durationS' => 64.2,
            'points' => 0, 'passed' => true, 'violations' => [],
        ];
        $payload['contentHash'] = hash('sha256', json_encode($payload));
        $this->withHeaders($auth)->postJson('/simulator/v1/sessions', $payload)->assertCreated()->assertJsonPath('data.passed', true);
        $this->withHeaders($auth)->postJson('/simulator/v1/sessions', $payload)->assertOk()->assertJsonPath('data.status', 'duplicate');
        $this->assertSame(1, SimulatorSession::query()->where('student_id', $student->id)->count());

        $this->flushHeaders();
        $this->actingAs($user);
        $this->get('/student/simulator')->assertOk()->assertSee('001-stop-semafor', false);
    }
}
