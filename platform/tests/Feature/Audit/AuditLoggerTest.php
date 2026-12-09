<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Organization;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\DatabaseTestCase;

final class AuditLoggerTest extends DatabaseTestCase
{
    public function test_flush_writes_buffered_events_as_append_only_rows(): void
    {
        $organization = Organization::factory()->create();
        $logger = app(AuditLogger::class);

        $logger->record(new AuditEvent(
            action: 'tenant.access_denied',
            resourceType: 'organization',
            resourceId: $organization->id,
            result: 'denied',
            context: ['reason' => 'no_active_membership'],
            actingOrganizationId: $organization->id,
        ));
        $logger->flush();

        $row = DB::table('access_audit_logs')->where('action', 'tenant.access_denied')->first();

        $this->assertNotNull($row);
        $this->assertSame($organization->id, $row->acting_organization_id);
        $this->assertSame('denied', $row->result);
        $this->assertSame(['reason' => 'no_active_membership'], json_decode((string) $row->context, true));
    }

    public function test_unknown_organization_does_not_break_flush(): void
    {
        $logger = app(AuditLogger::class);
        $logger->record(new AuditEvent(
            action: 'tenant.access_denied',
            resourceType: 'organization',
            resourceId: 'not-a-uuid',
            actingOrganizationId: (string) Str::uuid(),
        ));
        $logger->flush();

        $row = DB::table('access_audit_logs')->where('action', 'tenant.access_denied')->first();

        $this->assertNotNull($row);
        $this->assertNull($row->acting_organization_id);
        $this->assertNull($row->resource_id);
    }

    public function test_audit_rows_cannot_be_updated_or_deleted(): void
    {
        $logger = app(AuditLogger::class);
        $logger->record(new AuditEvent(action: 'x.y', resourceType: 'test'));
        $logger->flush();

        $this->expectException(QueryException::class);
        DB::table('access_audit_logs')->where('action', 'x.y')->delete();
    }
}
