<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * Podaci o jednom audit događaju koji se upisuje u access_audit_logs.
 */
final class AuditEvent
{
    /**
     * @param  array<string, mixed>|null  $context
     */
    public function __construct(
        public readonly string $action,
        public readonly string $resourceType,
        public readonly ?string $resourceId = null,
        public readonly ?string $result = null,
        public readonly ?array $context = null,
        public readonly ?string $actorUserId = null,
        public readonly ?string $actingOrganizationId = null,
        public readonly ?string $patientIdentityId = null,
        public readonly ?string $purpose = null,
        public readonly ?string $consentGrantId = null,
    ) {}
}
