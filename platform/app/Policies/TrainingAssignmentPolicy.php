<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TrainingAssignment;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class TrainingAssignmentPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, TrainingAssignment $assignment): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $assignment);
    }
}
