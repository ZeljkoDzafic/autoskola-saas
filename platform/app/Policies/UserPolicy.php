<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class UserPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function view(User $user, User $target): bool
    {
        return $user->is_platform_admin === true || $user->id === $target->id;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function update(User $user, User $target): bool
    {
        return $user->is_platform_admin === true || $user->id === $target->id;
    }

    public function delete(User $user, User $target): bool
    {
        return $user->is_platform_admin === true;
    }
}
