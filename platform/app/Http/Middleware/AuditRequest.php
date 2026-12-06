<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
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
            resourceId: $request->id ?? 'unknown',
            result: $response->getStatusCode() >= 400 ? 'denied' : 'ok',
            context: [
                'method' => $request->method(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
            ],
            actorUserId: $request->user()?->id,
        ));

        return $response;
    }
}
