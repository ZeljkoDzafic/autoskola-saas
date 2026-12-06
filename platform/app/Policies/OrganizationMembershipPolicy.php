<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\OrganizationMembership;
use App\Models\User;

final class OrganizationMembershipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function view(User $user, OrganizationMembership $membership): bool
    {
        return $user->is_platform_admin === true;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function update(User $user, OrganizationMembership $membership): bool
    {
        return $user->is_platform_admin === true;
    }

    public function delete(User $user, OrganizationMembership $membership): bool
    {
        return $user->is_platform_admin === true;
    }
}
