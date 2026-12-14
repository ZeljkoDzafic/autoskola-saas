<?php

use App\Http\Middleware\AuditRequest;
use App\Http\Middleware\AuthenticateApiKey;
use App\Http\Middleware\CanonicalHost;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCacheControlHeader;
use App\Http\Middleware\SetUiLocale;
use App\Http\Middleware\VideoEmbedCsp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->trustHosts(at: fn (): array => config('app.trusted_hosts'), subdomains: false);
        $middleware->prepend(CanonicalHost::class);

        $middleware->redirectGuestsTo(fn (): string => route('student.login-page'));

        $middleware->append(AuditRequest::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: SetUiLocale::class);

        // Hands `frame-src https://fast.wistia.net` to SecurityHeaders only on the page that renders a video (docs/HOW-IT-WORKS.md).
        $middleware->web(append: VideoEmbedCsp::class);

        // Potpisani webhookovi provajdera nemaju sesiju ni CSRF token; vjerodostojnost dokazuje potpis/secret (vidi kontrolere).
        $middleware->validateCsrfTokens(except: ['placanje/monri/*/callback', 'placanje/pretplata/*/webhook', 'webhooks/*']);

        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'tenant.required' => RequireTenant::class,
            'api.key' => AuthenticateApiKey::class,
            'cache.control' => SetCacheControlHeader::class,
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        Integration::handles($exceptions);
    })->create();
