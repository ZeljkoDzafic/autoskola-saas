<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningAssignment;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

/** Obavezne teme dodjeljuje osoblje koje upravlja terminima i polaznicima (isto kao zadaci obuke). */
final class LearningAssignmentPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function view(User $user, LearningAssignment $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, LearningAssignment $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, LearningAssignment $record): bool
    {
        return $this->viewAny($user);
    }
}
