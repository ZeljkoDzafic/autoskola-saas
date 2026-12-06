<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class OrganizationPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function view(User $user, Organization $organization): bool
    {
        return $user->is_platform_admin === true || $user->organizationMemberships()
            ->where('organization_id', $organization->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function update(User $user, Organization $organization): bool
    {
        return $user->is_platform_admin === true;
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->is_platform_admin === true;
    }
}
