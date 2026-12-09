<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StudentProgress;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class StudentProgressPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::StudentSelfService);
    }

    public function view(User $user, StudentProgress $progress): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::StudentSelfService, $progress);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService);
    }

    public function update(User $user, StudentProgress $progress): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService, $progress);
    }

    public function delete(User $user, StudentProgress $progress): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService, $progress);
    }
}
