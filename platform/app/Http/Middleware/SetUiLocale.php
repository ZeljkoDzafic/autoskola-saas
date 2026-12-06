<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetUiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('ui_locale')
            ?? $request->cookie('ui_locale')
            ?? ($request->acceptsHtml() ? $request->getPreferredLanguage(['bs', 'sr', 'hr', 'sl', 'mk', 'en']) : 'bs')
            ?? 'bs';

        app()->setLocale($locale);

        return $next($request);
    }
}
