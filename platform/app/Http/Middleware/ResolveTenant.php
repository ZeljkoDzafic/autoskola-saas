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
use Illuminate\Support\Str;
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

    public function handle(Request $request, Closure $next, ?string $audience = null): Response
    {
        $organizationId = $request->header('X-Organization-ID')
            ?? ($request->hasSession() ? $request->session()->get('active_organization_id') : null);

        abort_unless($organizationId === null || (is_string($organizationId) && Str::isUuid($organizationId)), 403);

        $user = $request->user();
        $memberships = $user instanceof User ? $user->organizationMemberships()
            ->where('active_from', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>=', now()->toDateString())) : null;

        if ($audience === 'student') {
            $memberships?->where('role', 'student');
        } elseif ($audience === 'staff') {
            $memberships?->where('role', '!=', 'student');
        }

        if ($organizationId === null && $audience !== null && $memberships !== null) {
            $organizations = (clone $memberships)->distinct()->limit(2)->pluck('organization_id');
            if ($audience === 'staff' && $organizations->count() > 1 && $request->isMethod('GET') && ! $request->expectsJson()) {
                return to_route('practice.choose-school');
            }
            $organizationId = $organizations->count() === 1 ? $organizations->first() : null;
        }

        if ($organizationId === null || ! $memberships?->where('organization_id', $organizationId)->exists()) {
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

        return DB::transaction(fn (): Response => $this->tenantContext->runFor(
            $organizationId,
            function () use ($organizationId, $next, $request): Response {
                $this->tenantVariable->set($organizationId);

                return $next($request);
            },
        ));
    }

    private function denialReason(?string $organizationId, mixed $user): string
    {
        if ($organizationId === null) {
            return 'no_organization_resolved';
        }

        return $user === null ? 'unauthenticated' : 'no_active_membership';
    }
}
