<?php

declare(strict_types=1);

namespace App\Support\Authorization;

use App\Models\OrganizationMembership;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

/**
 * Evaluates access decisions using the formula:
 *   allow = tenant_membership ∧ role_permission ∧ care_relationship ∧ purpose ∧ record_scope
 *
 * tenant_membership i role_permission dobijaju se iz aktivnog tenant konteksta
 * (TenantContext), nikad iz inputa klijenta.
 */
final class AccessEvaluator
{
    public function evaluate(User $user, Permission $permission, Purpose $purpose, mixed $record = null): bool
    {
        $context = app(TenantContext::class);

        // 1. tenant_membership: korisnik mora imati aktivno clanstvo u trenutnom tenantu
        if (! $context->has()) {
            return false;
        }

        $membership = OrganizationMembership::query()
            ->where('user_id', $user->id)
            ->where('organization_id', $context->id())
            ->where('active_from', '<=', now()->toDateString())
            ->where(function ($q) {
                $q->whereNull('active_until')->orWhere('active_until', '>=', now()->toDateString());
            })
            ->first();

        if (! $membership) {
            return false;
        }

        // 2. role_permission: dozvola mora biti u listi dozvola uloge člana
        $permissions = $membership->permissions ?? [];
        if (! is_array($permissions)) {
            $permissions = [];
        }
        $hasPermission = in_array($permission->value, $permissions, true);
        if (! $hasPermission) {
            return false;
        }

        // 3. purpose: svrha mora biti dozvoljena za ovu dozvolu
        if (! in_array($purpose, $permission->allowedPurposes(), true)) {
            return false;
        }

        // 4. care_relationship / record_scope: ako je record student-Scoped, proveri vezu
        if ($permission->isStudentScoped() && $record !== null) {
            return $this->evaluateCareRelationship($user, $record);
        }

        return true;
    }

    private function evaluateCareRelationship(User $user, mixed $record): bool
    {
        // Student je pristupan ako pripada istom tenantu (organizaciji) — cross-tenant
        // pristup zabranjen bez consent grant-a (koji ovde nije implementovan za autokole).
        $studentId = $record instanceof Student ? $record->id : null;
        if ($studentId === null) {
            return false;
        }

        $student = Student::query()->find($studentId);

        return $student !== null && $student->organization_id === $this->contextId();
    }

    private function contextId(): ?string
    {
        return app(TenantContext::class)->id();
    }
}
