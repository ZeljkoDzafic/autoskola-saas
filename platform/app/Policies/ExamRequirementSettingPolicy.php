<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ExamRequirementSetting;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class ExamRequirementSettingPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::CategoryManage, Purpose::Scheduling);
    }

    public function view(User $user, ExamRequirementSetting $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::CategoryManage, Purpose::Scheduling);
    }

    public function update(User $user, ExamRequirementSetting $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, ExamRequirementSetting $record): bool
    {
        return $this->create($user);
    }
}
