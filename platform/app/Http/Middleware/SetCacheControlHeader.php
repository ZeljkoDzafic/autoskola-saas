<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetCacheControlHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (str_starts_with($request->path(), 'public/')) {
            $response->headers->set('Cache-Control', 'public, max-age=60');
        } else {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
