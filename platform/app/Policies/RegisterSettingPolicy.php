<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RegisterSetting;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\InstructorScope;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class RegisterSettingPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::InstructorManage, Purpose::Scheduling);
    }

    public function view(User $user, RegisterSetting $setting): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, RegisterSetting $setting): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, RegisterSetting $setting): bool
    {
        return false;
    }
}
