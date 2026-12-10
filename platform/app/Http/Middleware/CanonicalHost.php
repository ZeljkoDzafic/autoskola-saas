<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Preusmjerava www i stare hostove na kanonski domen proizvoda (config app.domain, vozacka.net)
 * trajnim (301) preusmjerenjem. Samo za sigurne metode, da se POST nikad ne izgubi.
 */
final class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = (string) config('app.domain');
        $host = strtolower($request->getHost());
        $legacy = array_map('strtolower', (array) config('app.legacy_hosts', []));

        if ($canonical !== '' && $request->isMethodSafe() && ($host === 'www.'.$canonical || in_array($host, $legacy, true))) {
            return redirect()->to('https://'.$canonical.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
