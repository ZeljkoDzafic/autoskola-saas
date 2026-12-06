<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AccessAuditLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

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

        $rows = array_map(fn (AuditEvent $e): array => [
            'actor_user_id' => $e->actorUserId,
            'acting_organization_id' => $e->actingOrganizationId ?? app(TenantContext::class)->id(),
            'action' => $e->action,
            'resource_type' => $e->resourceType,
            'resource_id' => $e->resourceId,
            'result' => $e->result ?? 'ok',
            'context' => $e->context ?? [],
            'created_at' => now()->toDateTimeString(),
        ]);

        DB::table('access_audit_logs')->insert($rows);
        $this->buffer = [];
    }
}
