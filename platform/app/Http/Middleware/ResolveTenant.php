<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ustav §3: svaki zahtjev mora imati aktivan tenant kontekst PRE bilo kog upita nad
 * tenant-owned podacima. Rezolvuje aktivnu organizaciju (header X-Organization-ID ili sesija),
 * provjerava aktivno clanstvo korisnika, postavlja TenantContext i PostgreSQL sesijsku
 * promjensku varijablu, a cijeli ostatak zahtjeva omotava u DB::transaction().
 */
final class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SetsPostgresTenantVariable $tenantVariable,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $organizationId = $request->header('X-Organization-ID')
            ?? $request->session()->get('active_organization_id');

        $user = $request->user();

        if ($organizationId === null || $user === null || ! $this->hasActiveMembership($user, $organizationId)) {
            $this->auditLogger->record(new AuditEvent(
                action: 'tenant.access_denied',
                resourceType: 'organization',
                resourceId: $organizationId,
                result: 'denied',
                context: ['reason' => $this->denialReason($organizationId, $user)],
                actorUserId: $user?->id,
                actingOrganizationId: $organizationId,
            ));

            abort(403, 'Nemate aktivno clanstvo u ovoj organizaciji.');
        }

        try {
            return DB::transaction(function () use ($organizationId, $user, $next, $request): Response {
                $this->tenantContext->set($organizationId);
                $this->tenantVariable->set($organizationId);

                return $next($request);
            });
        } finally {
            $this->tenantContext->forget();
        }
    }

    private function hasActiveMembership(User $user, string $organizationId): bool
    {
        return $user->organizationMemberships()
            ->where('organization_id', $organizationId)
            ->where('active_from', '<=', now()->toDateString())
            ->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', now()->toDateString()))
            ->exists();
    }

    private function denialReason(?string $organizationId, mixed $user): string
    {
        if ($organizationId === null) {
            return 'no_organization_resolved';
        }

        return $user === null ? 'unauthenticated' : 'no_active_membership';
    }
}
