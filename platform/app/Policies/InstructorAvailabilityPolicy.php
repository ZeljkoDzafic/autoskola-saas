<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InstructorAvailability;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class InstructorAvailabilityPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function view(User $user, InstructorAvailability $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, InstructorAvailability $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, InstructorAvailability $record): bool
    {
        return $this->viewAny($user);
    }
}
