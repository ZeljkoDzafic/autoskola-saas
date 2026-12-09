<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Livewire\Mechanisms\HandleComponents\Checksum;
use Symfony\Component\HttpFoundation\Response;

final class ScopePracticeUpdates
{
    public function __construct(private readonly ResolveTenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $practice = 0;
        $components = $request->input('components', []);

        abort_unless(is_array($components), 422);

        foreach ($components as $component) {
            $snapshot = is_string($component['snapshot'] ?? null) ? json_decode($component['snapshot'], true) : null;
            $path = $snapshot['memo']['path'] ?? null;

            if (is_string($path) && ($path === 'practice' || str_starts_with($path, 'practice/')) && $path !== 'practice/login') {
                abort_unless(is_string($snapshot['checksum'] ?? null), 422);
                Checksum::verify($snapshot);
                $practice++;
            }
        }

        if ($practice === 0) {
            return $next($request);
        }

        abort_unless($practice === count($components), 422);

        return $this->tenant->handle($request, $next, 'staff');
    }
}
