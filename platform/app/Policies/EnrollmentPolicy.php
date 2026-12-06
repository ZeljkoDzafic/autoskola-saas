<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class EnrollmentPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::Scheduling);
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::Scheduling, $enrollment->student);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment);
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment, $enrollment->student);
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment, $enrollment->student);
    }
}
