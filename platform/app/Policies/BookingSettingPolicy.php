<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BookingSetting;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class BookingSettingPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function view(User $user, BookingSetting $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, BookingSetting $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, BookingSetting $record): bool
    {
        return $this->viewAny($user);
    }
}
