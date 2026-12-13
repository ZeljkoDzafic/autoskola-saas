<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Simulator\BuildPublisher;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Servira objavljeni build web simulatora (public/simulator/<current>/) iza Laravela da zaglavlja budu pod kontrolom aplikacije:
 * hash-ovani fajlovi u assets/ su `immutable` (godinu dana), index.html i manifest.json `no-cache`; CSP bez inline skripti i okvir samo sa istog origina.
 */
final class SimulatorApp extends Controller
{
    private const array TYPES = [
        'html' => 'text/html; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'css' => 'text/css; charset=utf-8', 'json' => 'application/json',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'woff2' => 'font/woff2',
    ];

    public function __invoke(Request $request, BuildPublisher $builds, string $path = 'index.html'): BinaryFileResponse
    {
        $version = $builds->current();
        abort_if($version === null, 404);
        abort_unless(preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$#', $path) === 1 && ! str_contains($path, '..') && ! str_starts_with(basename($path), '.'), 404);
        $base = realpath($builds->root().'/'.$version);
        $file = $base === false ? false : realpath($base.'/'.$path);
        abort_if($file === false || ! str_starts_with($file, $base.DIRECTORY_SEPARATOR) || ! is_file($file), 404);
        $type = self::TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
        abort_if($type === null, 404);

        $immutable = str_starts_with($path, 'assets/') && preg_match('/-[A-Za-z0-9_-]{6,}\.[a-z0-9]+$/', $path) === 1;
        $api = config('simulator.api_url');
        $apiOrigin = is_string($api) && ($p = parse_url($api)) !== false && isset($p['scheme'], $p['host']) ? " {$p['scheme']}://{$p['host']}".(isset($p['port']) ? ':'.$p['port'] : '') : '';
        $request->attributes->set('simulator_app_csp', "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; connect-src 'self'{$apiOrigin}; base-uri 'none'; form-action 'none'; frame-ancestors 'self'; object-src 'none'");

        return response()->file($file, [
            'Content-Type' => $type,
            'Cache-Control' => $immutable ? 'public, max-age=31536000, immutable' : 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
