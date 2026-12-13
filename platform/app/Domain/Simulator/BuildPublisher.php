<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Support\Cast;
use InvalidArgumentException;
use ZipArchive;

/**
 * Objava builda web simulatora (`npm run build` u repou simulatora, artefakt `vozacka-simulator-<verzija>.zip`) u `public/simulator/<verzija>/`.
 *
 * Provjere prije objave: SHA-256 zip-a, `manifest.json` (ime, protokol, verzija, SHA-256 i velicina SVAKOG fajla, bez dodatnih fajlova),
 * index.html bez inline skripti (CSP) i kompatibilnost sa serverskim katalogom (svaki scenarij iz manifesta mora postojati kao izdanje sa istom verzijom
 * pravila; verzija pravila mora biti `current` osim uz --allow-legacy). Pokazivac `public/simulator/current` sadrzi verziju; zadrzavaju se
 * trenutna i prethodne dvije verzije (rollback).
 *
 * @phpstan-type Published array{version: string, files: int, previous: string|null, removed: list<string>}
 */
final class BuildPublisher
{
    public const string PROTOCOL = 'vozacka-api-v1';

    public const string NAME = 'vozacka-simulator-web';

    public const int KEEP_PREVIOUS = 2;

    public function __construct(private readonly CatalogSource $catalog, private readonly ?string $root = null) {}

    public function root(): string
    {
        return $this->root ?? (is_string(config('simulator.builds_path')) && config('simulator.builds_path') !== '' ? (string) config('simulator.builds_path') : public_path('simulator'));
    }

    public function current(): ?string
    {
        $file = $this->root().'/current';
        $v = is_file($file) ? trim((string) file_get_contents($file)) : '';

        return preg_match('/^\d+\.\d+\.\d+$/', $v) === 1 && is_dir($this->root().'/'.$v) ? $v : null;
    }

    /** @return list<string> objavljene verzije, najnovije objavljena prva */
    public function versions(): array
    {
        $out = [];
        foreach (glob($this->root().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $v = basename($dir);
            if (preg_match('/^\d+\.\d+\.\d+$/', $v) === 1) {
                $out[$v] = is_file($dir.'/.published') ? (int) file_get_contents($dir.'/.published') : (int) filemtime($dir);
            }
        }
        arsort($out);

        return array_map('strval', array_keys($out));
    }

    /**
     * @return Published
     */
    public function publish(string $path, ?string $sha256 = null, bool $allowLegacy = false, bool $force = false): array
    {
        $tmp = sys_get_temp_dir().'/simbuild-'.bin2hex(random_bytes(6));
        try {
            $dir = $this->materialize($path, $sha256, $tmp);
            $manifest = $this->verify($dir, $allowLegacy);
            $version = Cast::str($manifest['version']);
            $target = $this->root().'/'.$version;
            if (is_dir($target) && ! $force) {
                throw new InvalidArgumentException("Version {$version} is already published (use --force to replace it).");
            }
            if (! is_dir($this->root()) && ! mkdir($this->root(), 0755, true) && ! is_dir($this->root())) {
                throw new InvalidArgumentException('Cannot create '.$this->root());
            }
            $previous = $this->current();
            $staging = $this->root().'/.staging-'.$version;
            self::delete($staging);
            self::copy($dir, $staging);
            file_put_contents($staging.'/.published', (string) time());
            self::delete($target);
            rename($staging, $target);
            file_put_contents($this->root().'/current', $version."\n");
            $removed = $this->prune($version);

            return ['version' => $version, 'files' => (is_array($manifest['files']) ? count($manifest['files']) : 0) + 1, 'previous' => $previous === $version ? null : $previous, 'removed' => $removed];
        } finally {
            self::delete($tmp);
        }
    }

    /** Vraca pokazivac na prethodnu objavljenu verziju. */
    public function rollback(): string
    {
        $versions = $this->versions();
        $current = $this->current();
        $candidates = array_values(array_filter($versions, static fn (string $v): bool => $v !== $current));
        if ($candidates === []) {
            throw new InvalidArgumentException('There is no previous version to roll back to.');
        }
        $to = $candidates[0];
        file_put_contents($this->root().'/current', $to."\n");

        return $to;
    }

    /** Adresa za iframe: objavljeni build (iza Laravel rute sa zaglavljima) ili konfigurisani izvor. */
    public function webUrl(): string
    {
        return $this->current() !== null ? '/simulator-app/index.html' : config()->string('simulator.web_url');
    }

    /** @return string direktorij sa raspakovanim ili izvornim buildom */
    private function materialize(string $path, ?string $sha256, string $tmp): string
    {
        if (is_dir($path)) {
            return rtrim($path, '/');
        }
        if (! is_file($path)) {
            throw new InvalidArgumentException("Build not found: {$path}");
        }
        $expected = $sha256 ?? $this->sidecar($path);
        if ($expected === null) {
            throw new InvalidArgumentException('Provide --sha256=<hash> or a '.basename($path).'.sha256 file next to the zip.');
        }
        if (! hash_equals(strtolower($expected), (string) hash_file('sha256', $path))) {
            throw new InvalidArgumentException('SHA-256 of the zip does not match.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Cannot open the zip.');
        }
        mkdir($tmp, 0755, true);
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = is_array($stat) ? (string) $stat['name'] : '';
            if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\') || str_contains($name, "\0")) {
                $zip->close();
                throw new InvalidArgumentException('Unsafe path in the zip: '.$name);
            }
            $total += (int) $stat['size'];
            if ($total > 64 * 1024 * 1024) {
                $zip->close();
                throw new InvalidArgumentException('The build is larger than 64 MB.');
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            $dest = $tmp.'/'.$name;
            if (! is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0755, true);
            }
            file_put_contents($dest, (string) $zip->getFromIndex($i));
        }
        $zip->close();

        return $tmp;
    }

    private function sidecar(string $zip): ?string
    {
        $file = $zip.'.sha256';
        if (! is_file($file)) {
            return null;
        }

        return preg_match('/^([0-9a-fA-F]{64})\b/', (string) file_get_contents($file), $m) === 1 ? $m[1] : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function verify(string $dir, bool $allowLegacy = false): array
    {
        $raw = is_file($dir.'/manifest.json') ? file_get_contents($dir.'/manifest.json') : false;
        /** @var array<string, mixed>|null $manifest */
        $manifest = $raw === false ? null : json_decode($raw, true);
        if (! is_array($manifest)) {
            throw new InvalidArgumentException('manifest.json is missing or invalid.');
        }
        if (($manifest['name'] ?? null) !== self::NAME) {
            throw new InvalidArgumentException('manifest.json: unexpected name.');
        }
        if (($manifest['protocol'] ?? null) !== self::PROTOCOL) {
            throw new InvalidArgumentException('manifest.json: protocol is not '.self::PROTOCOL.' (client and server contract differ).');
        }
        $version = $manifest['version'] ?? null;
        if (! is_string($version) || preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
            throw new InvalidArgumentException('manifest.json: version must be semver (x.y.z).');
        }
        $files = $manifest['files'] ?? null;
        if (! is_array($files) || $files === [] || ! isset($files['index.html'])) {
            throw new InvalidArgumentException('manifest.json: files must list index.html.');
        }
        foreach ($files as $rel => $info) {
            $rel = (string) $rel;
            if (preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$#', $rel) !== 1 || str_contains($rel, '..') || ! is_array($info)) {
                throw new InvalidArgumentException('manifest.json: unsafe or invalid file entry: '.$rel);
            }
            $file = $dir.'/'.$rel;
            if (! is_file($file)) {
                throw new InvalidArgumentException('File from the manifest is missing: '.$rel);
            }
            if (($info['sha256'] ?? null) !== hash_file('sha256', $file) || Cast::int($info['size'] ?? -1) !== filesize($file)) {
                throw new InvalidArgumentException('File does not match the manifest (SHA-256/size): '.$rel);
            }
        }
        foreach (self::listFiles($dir) as $rel) {
            if ($rel !== 'manifest.json' && ! isset($files[$rel])) {
                throw new InvalidArgumentException('File is not in the manifest: '.$rel);
            }
        }
        $html = (string) file_get_contents($dir.'/index.html');
        if (preg_match('#<script(?![^>]*\ssrc=)[^>]*>#i', $html) === 1) {
            throw new InvalidArgumentException('index.html contains an inline script (not allowed by the CSP).');
        }
        $this->checkCompatibility($manifest, $allowLegacy);

        return $manifest;
    }

    /** @param array<string, mixed> $manifest */
    private function checkCompatibility(array $manifest, bool $allowLegacy): void
    {
        $scenarios = $manifest['scenarios'] ?? null;
        $rulesets = $manifest['rulesets'] ?? null;
        if (! is_array($scenarios) || $scenarios === [] || ! is_array($rulesets) || $rulesets === []) {
            throw new InvalidArgumentException('manifest.json: scenarios and rulesets are required.');
        }
        foreach ($scenarios as $id => $rawVersion) {
            $scenarioVersion = Cast::str($rawVersion);
            $current = $this->catalog->current((string) $id);
            if ($current === null) {
                throw new InvalidArgumentException("The server catalog does not know scenario {$id}.");
            }
            $rulesetVersion = $rulesets[$current['ruleset_key']] ?? null;
            if (! is_string($rulesetVersion)) {
                throw new InvalidArgumentException("manifest.json has no ruleset {$current['ruleset_key']} for {$id}.");
            }
            if ($this->catalog->find((string) $id, $scenarioVersion, $rulesetVersion) === null) {
                throw new InvalidArgumentException("Incompatible: the server catalog has no release of {$id} {$scenarioVersion} with ruleset {$rulesetVersion} (session would be rejected with version_mismatch).");
            }
            if (! $allowLegacy && ($current['version'] !== $scenarioVersion || $current['ruleset_version'] !== $rulesetVersion)) {
                throw new InvalidArgumentException("The build uses {$id} {$scenarioVersion}/{$rulesetVersion} but the server current is {$current['version']}/{$current['ruleset_version']} (use --allow-legacy to publish anyway).");
            }
        }
    }

    /** @return list<string> */
    private function prune(string $keepVersion): array
    {
        $versions = $this->versions();
        $keep = [$keepVersion];
        foreach ($versions as $v) {
            if (count($keep) > self::KEEP_PREVIOUS) {
                break;
            }
            if (! in_array($v, $keep, true)) {
                $keep[] = $v;
            }
        }
        $removed = [];
        foreach ($versions as $v) {
            if (! in_array($v, $keep, true) && $v !== $this->current()) {
                self::delete($this->root().'/'.$v);
                $removed[] = $v;
            }
        }

        return $removed;
    }

    /** @return list<string> */
    private static function listFiles(string $dir, string $prefix = ''): array
    {
        $out = [];
        foreach (scandir($dir) ?: [] as $n) {
            if ($n === '.' || $n === '..') {
                continue;
            }
            $p = $dir.'/'.$n;
            if (is_dir($p)) {
                array_push($out, ...self::listFiles($p, $prefix.$n.'/'));
            } else {
                $out[] = $prefix.$n;
            }
        }

        return $out;
    }

    private static function copy(string $from, string $to): void
    {
        mkdir($to, 0755, true);
        foreach (scandir($from) ?: [] as $n) {
            if ($n === '.' || $n === '..') {
                continue;
            }
            is_dir($from.'/'.$n) ? self::copy($from.'/'.$n, $to.'/'.$n) : copy($from.'/'.$n, $to.'/'.$n);
        }
    }

    private static function delete(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            unlink($path);

            return;
        }
        if (! is_dir($path)) {
            return;
        }
        foreach (scandir($path) ?: [] as $n) {
            if ($n !== '.' && $n !== '..') {
                self::delete($path.'/'.$n);
            }
        }
        rmdir($path);
    }
}
