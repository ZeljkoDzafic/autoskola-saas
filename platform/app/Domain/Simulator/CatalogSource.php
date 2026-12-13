<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Support\Cast;
use InvalidArgumentException;

/**
 * Seed katalog simulatora: scenariji i pravila (ruleset) kopirani iz repoa simulatora (`shared/scenarios`, `shared/rulesets`) u
 * `database/simulator-catalog`. Fajlovi se NE uredjuju rucno: `php artisan simulator:catalog-import` ih kopira i upisuje `manifest.json`
 * (izvor, commit, SHA-256 svakog fajla). Ovdje se citaju i strogo validiraju; kvar u seedu prekida ucitavanje, nikad ne ulazi u bazu.
 *
 * Svaki par (scenarij vN, ruleset vN) je jedno izdanje. Najnovije izdanje po kljucu je `current`; starija su `legacy`: ostaju
 * prihvatljiva za sesije starih klijenata, ali se ne nude za dodjelu.
 *
 * @phpstan-type Release array{key: string, version: string, title: string, category: string, difficulty: int, description: string|null, ruleset_key: string, ruleset_version: string, ruleset_official: bool, fail_at_points: int, violation_rules: array<string, array{points: int, critical: bool, lesson?: string}>, generation: int, source: string}
 * @phpstan-type Manifest array{source: array<string, mixed>, files: array<string, mixed>}
 */
final class CatalogSource
{
    /** @var array<string, non-empty-list<Release>>|null */
    private ?array $cache = null;

    public function __construct(private readonly ?string $path = null) {}

    public function path(): string
    {
        return $this->path ?? (is_string(config('simulator.catalog_path')) ? (string) config('simulator.catalog_path') : base_path('database/simulator-catalog'));
    }

    /** @return Manifest manifest.json (izvor i kontrolni zbirovi) */
    public function manifest(): array
    {
        $file = $this->path().'/manifest.json';
        $raw = is_file($file) ? file_get_contents($file) : false;
        if ($raw === false) {
            throw new InvalidArgumentException('Simulator catalog manifest is missing: '.$file);
        }
        $manifest = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($manifest) || ! is_array($manifest['source'] ?? null) || ! is_array($manifest['files'] ?? null)) {
            throw new InvalidArgumentException('Simulator catalog manifest is malformed.');
        }

        /** @var Manifest $manifest */
        return $manifest;
    }

    /**
     * Izdanja po kljucu scenarija, od najnovijeg; prvi je `current`.
     *
     * @return array<string, non-empty-list<Release>>
     */
    public function releases(): array
    {
        return $this->cache ??= $this->load();
    }

    /** @return Release|null najnovije izdanje scenarija */
    public function current(string $key): ?array
    {
        return $this->releases()[$key][0] ?? null;
    }

    /** @return Release|null izdanje po (kljuc, verzija scenarija, verzija pravila) */
    public function find(string $key, string $version, string $rulesetVersion): ?array
    {
        foreach ($this->releases()[$key] ?? [] as $release) {
            if ($release['version'] === $version && $release['ruleset_version'] === $rulesetVersion) {
                return $release;
            }
        }

        return null;
    }

    /** @return array<string, non-empty-list<Release>> */
    private function load(): array
    {
        $manifest = $this->manifest();
        $meta = $this->json($this->path().'/scenario-meta.json');
        $dir = $this->path();

        /** @var array<string, array{id: string, version: string, official: bool, fail_at_points: int, violation_rules: array<string, array{points: int, critical: bool, lesson?: string}>}> $rulesets */
        $rulesets = [];
        $scenarios = [];
        foreach (array_keys($manifest['files']) as $relative) {
            $relative = (string) $relative;
            $file = $dir.'/'.$relative;
            if (! is_file($file)) {
                throw new InvalidArgumentException('Catalog file listed in the manifest is missing: '.$relative);
            }
            $expected = $manifest['files'][$relative];
            if (! is_array($expected) || ($expected['sha256'] ?? null) !== hash_file('sha256', $file)) {
                throw new InvalidArgumentException('Catalog file does not match the manifest checksum (edited by hand?): '.$relative);
            }
            if (str_starts_with($relative, 'rulesets/')) {
                $rulesets[$relative] = $this->ruleset($this->json($file), $relative);
            } elseif (str_starts_with($relative, 'scenarios/')) {
                $scenarios[$relative] = $this->json($file);
            }
        }

        $out = [];
        foreach ($scenarios as $relative => $scenario) {
            $id = $this->text($scenario, 'id', $relative);
            $version = $this->text($scenario, 'version', $relative);
            $title = $this->text($scenario, 'title', $relative);
            $rulesetId = $this->text($scenario, 'ruleset', $relative);
            // Scenarij vN koristi ruleset vN (isti sufiks naziva fajla): scenarios/<id>.vN.json -> rulesets/<ruleset>.vN.json.
            $generation = preg_match('/\.(v\d+)\.json$/', $relative, $m) === 1 ? $m[1] : throw new InvalidArgumentException('Catalog file name needs a .vN suffix: '.$relative);
            $ruleset = $rulesets['rulesets/'.$rulesetId.'.'.$generation.'.json'] ?? throw new InvalidArgumentException("No ruleset {$rulesetId} {$generation} for scenario {$relative}.");
            if ($ruleset['id'] !== $rulesetId) {
                throw new InvalidArgumentException("Ruleset id mismatch for {$relative}.");
            }
            $info = is_array($meta[$id] ?? null) ? $meta[$id] : throw new InvalidArgumentException("scenario-meta.json has no entry for {$id}.");
            $category = Cast::str($info['category'] ?? '');
            $difficulty = Cast::int($info['difficulty'] ?? 0);
            if ($category === '' || strlen($category) > 30 || $difficulty < 1 || $difficulty > 3) {
                throw new InvalidArgumentException("scenario-meta.json entry for {$id} needs category (<=30 chars) and difficulty 1-3.");
            }

            $out[$id][] = [
                'key' => $id, 'version' => $version, 'title' => $title, 'category' => $category, 'difficulty' => $difficulty,
                'description' => isset($scenario['summary']) && is_string($scenario['summary']) ? mb_substr($scenario['summary'], 0, 500) : null,
                'ruleset_key' => $ruleset['id'], 'ruleset_version' => $ruleset['version'], 'ruleset_official' => $ruleset['official'],
                'fail_at_points' => $ruleset['fail_at_points'], 'violation_rules' => $ruleset['violation_rules'],
                'generation' => (int) substr($generation, 1), 'source' => $relative,
            ];
        }
        foreach ($out as $key => $list) {
            usort($list, static fn (array $a, array $b): int => $b['generation'] <=> $a['generation']);
            $out[$key] = $list;
        }
        ksort($out);

        return $out;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{id: string, version: string, official: bool, fail_at_points: int, violation_rules: array<string, array{points: int, critical: bool, lesson?: string}>}
     */
    private function ruleset(array $data, string $file): array
    {
        $params = is_array($data['params'] ?? null) ? $data['params'] : (is_array($data['scoring'] ?? null) ? $data['scoring'] : []);
        $failAt = $params['failAtPoints'] ?? null;
        if (! is_int($failAt) || $failAt < 1) {
            throw new InvalidArgumentException("Ruleset {$file} needs an integer failAtPoints >= 1.");
        }
        if (! is_array($data['violations'] ?? null) || $data['violations'] === []) {
            throw new InvalidArgumentException("Ruleset {$file} has no violations.");
        }
        $rules = [];
        foreach ($data['violations'] as $type => $def) {
            if (! is_string($type) || preg_match('/^[a-z][a-z0-9_]{0,59}$/', $type) !== 1 || ! is_array($def)) {
                throw new InvalidArgumentException("Ruleset {$file}: invalid violation type.");
            }
            if (! is_int($def['points'] ?? null) || $def['points'] < 0 || $def['points'] > 100 || ! is_bool($def['critical'] ?? null)) {
                throw new InvalidArgumentException("Ruleset {$file}: violation {$type} needs integer points 0-100 and boolean critical.");
            }
            $rule = ['points' => $def['points'], 'critical' => $def['critical']];
            if (isset($def['lesson']) && is_string($def['lesson']) && $def['lesson'] !== '') {
                $rule['lesson'] = $def['lesson'];
            }
            $rules[$type] = $rule;
        }

        return [
            'id' => $this->text($data, 'id', $file), 'version' => $this->text($data, 'version', $file),
            'official' => ($data['official'] ?? null) === true, 'fail_at_points' => $failAt, 'violation_rules' => $rules,
        ];
    }

    /** @return array<string, mixed> */
    private function json(string $file): array
    {
        $raw = is_file($file) ? file_get_contents($file) : false;
        if ($raw === false) {
            throw new InvalidArgumentException('Catalog file is missing: '.$file);
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($data)) {
            throw new InvalidArgumentException('Catalog file is not a JSON object: '.$file);
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /** @param array<string, mixed> $data */
    private function text(array $data, string $field, string $file): string
    {
        $value = $data[$field] ?? null;
        if (! is_string($value) || $value === '' || strlen($value) > 160) {
            throw new InvalidArgumentException("{$file}: field {$field} is required.");
        }

        return $value;
    }
}
