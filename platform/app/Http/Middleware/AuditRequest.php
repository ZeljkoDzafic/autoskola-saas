<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AuditRequest
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->auditLogger->record(new AuditEvent(
            action: 'http.request',
            resourceType: 'request',
            resourceId: null,
            result: $response->getStatusCode() >= 400 ? 'denied' : 'ok',
            context: [
                'method' => $request->method(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
            ],
            actorUserId: $request->user()?->id,
            actingOrganizationId: $this->organizationId($request),
        ));

        return $response;
    }

    /** Audit se upisuje tek nakon odgovora, da ne usporava zahtjev i da sadrzi i odbijene zahtjeve. */
    public function terminate(Request $request, Response $response): void
    {
        $this->auditLogger->flush();
    }

    private function organizationId(Request $request): ?string
    {
        $organizationId = $request->header('X-Organization-ID')
            ?? ($request->hasSession() ? $request->session()->get('active_organization_id') : null);

        return is_string($organizationId) && Str::isUuid($organizationId) ? $organizationId : null;
    }
}
