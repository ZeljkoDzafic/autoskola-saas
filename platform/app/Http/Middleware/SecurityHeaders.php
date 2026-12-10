<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Osnovna sigurnosna zaglavlja za sve odgovore.
 *
 * CSP namjerno ne postavlja `default-src`/`script-src`: Filament, Livewire i Alpine koriste inline
 * skripte i `eval`, pa bi `default-src 'self'` u produkciji razbio panele i portal (ranije je
 * ogranicenje bilo relaksirano samo u lokalnom okruzenju). Zato se postavljaju `frame-ancestors`,
 * `base-uri`, `form-action` i `object-src`; strozi script-src trazio bi nonce kroz cijeli Filament.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), payment=(), geolocation=()');
        // Stranica preusmjerenja na naplatu (T-27) smije poslati formu samo na tacno jedan eksterni host koji kontroler odredi.
        $formAction = $request->attributes->get('csp_form_action');
        $formAction = is_string($formAction) && preg_match('#^https://[A-Za-z0-9.-]+$#', $formAction) === 1 ? ' '.$formAction : '';
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'{$formAction}; object-src 'none'");

        if ($request->isSecure() && app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
