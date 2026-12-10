<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetUiLocale
{
    /** Podrazumijevani jezik: srpski (latinica). Nema ćiriličnog `sr` lokala. */
    public const string DEFAULT = 'sr';

    public const array SUPPORTED = ['sr', 'bs', 'hr', 'sl', 'mk', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::normalize($request->session()->get('ui_locale'))
            ?? self::normalize($request->cookie('ui_locale'))
            // Jezik preglednika se ne gleda (odluka vlasnika proizvoda 2026-12-10): srpski
            // latinica je prvi jezik za svakoga; drugi jezik samo preko biraca.
            ?? self::DEFAULT;

        app()->setLocale($locale);

        return $next($request);
    }

    /**
     * Svodi oznake poput `sr-Cyrl-RS`, `sr_Latn` ili `BS-ba` na podrzani lokal.
     * Nepoznata vrijednost daje null (poziv pada na sljedeci izvor, na kraju na DEFAULT).
     */
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $primary = strtolower(strtok($value, '-_') ?: '');

        return in_array($primary, self::SUPPORTED, true) ? $primary : null;
    }
}
