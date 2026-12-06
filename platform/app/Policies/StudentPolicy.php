<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class StudentPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::Scheduling);
    }

    public function view(User $user, Student $student): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::Scheduling, $student);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment, $student);
    }
}
