<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AccessAuditLog;
use App\Models\User;

final class AccessAuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function view(User $user, AccessAuditLog $log): bool
    {
        return $user->is_platform_admin === true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AccessAuditLog $log): bool
    {
        return false;
    }

    public function delete(User $user, AccessAuditLog $log): bool
    {
        return false;
    }
}
