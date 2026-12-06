<?php

declare(strict_types=1);

namespace App\Support\Authorization;

use App\Models\User;
use App\Support\Tenancy\TenantContext;

/**
 * Trait za policy klase. Deleguje odluku o pristupu na AccessEvaluator koji primenjuje
 * formulu: allow = tenant_membership ∧ role_permission ∧ care_relationship ∧ purpose ∧ record_scope.
 */
trait EvaluatesAccess
{
    public function decide(User $user, Permission $permission, Purpose $purpose, mixed $record = null): bool
    {
        return app(AccessEvaluator::class)->evaluate($user, $permission, $purpose, $record);
    }
}
