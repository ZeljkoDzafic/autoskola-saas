<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetUiLocale
{
    public const array SUPPORTED = ['bs', 'sr', 'hr', 'sl', 'mk', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('ui_locale')
            ?? $request->cookie('ui_locale')
            ?? ($request->acceptsHtml() ? $request->getPreferredLanguage(self::SUPPORTED) : 'bs')
            ?? 'bs';

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'bs');

        return $next($request);
    }
}
