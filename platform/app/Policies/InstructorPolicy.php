<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Instructor;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class InstructorPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function view(User $user, Instructor $instructor): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function update(User $user, Instructor $instructor): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function delete(User $user, Instructor $instructor): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }
}
