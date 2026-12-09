<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TheoryClass;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class TheoryClassPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function view(User $user, TheoryClass $class): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $class);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function update(User $user, TheoryClass $class): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $class);
    }

    public function delete(User $user, TheoryClass $class): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $class);
    }
}
