<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Buffera audit događaje tokom requesta i upisuje ih u access_audit_logs (append-only).
 */
final class AuditLogger
{
    /** @var list<AuditEvent> */
    private array $buffer = [];

    public function record(AuditEvent $event): void
    {
        $this->buffer[] = $event;
    }

    public function flush(): void
    {
        if ($this->buffer === []) {
            return;
        }

        $events = $this->buffer;
        $this->buffer = [];

        $organizationIds = array_values(array_unique(array_filter(
            array_map(static fn (AuditEvent $e): ?string => $e->actingOrganizationId, $events),
            static fn (?string $id): bool => $id !== null && Str::isUuid($id),
        )));
        $known = $organizationIds === []
            ? []
            : DB::table('organizations')->whereIn('id', $organizationIds)->pluck('id')->all();

        $rows = array_map(function (AuditEvent $e) use ($known): array {
            $organizationId = $e->actingOrganizationId ?? app(TenantContext::class)->id();

            return [
                'actor_user_id' => $e->actorUserId,
                // Odbijeni zahtjevi mogu nositi nepostojeci organization id; FK ne smije obaraiti upis.
                'acting_organization_id' => $organizationId !== null && in_array($organizationId, $known, true) ? $organizationId : null,
                'action' => $e->action,
                'resource_type' => $e->resourceType,
                'resource_id' => $e->resourceId !== null && Str::isUuid($e->resourceId) ? $e->resourceId : null,
                'result' => $e->result ?? 'ok',
                'context' => json_encode($e->context ?? [], JSON_THROW_ON_ERROR),
                'created_at' => now()->toDateTimeString(),
            ];
        }, $events);

        DB::table('access_audit_logs')->insert($rows);
    }
}
