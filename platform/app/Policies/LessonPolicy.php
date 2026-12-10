<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\InstructorScope;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class LessonPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function view(User $user, Lesson $lesson): bool
    {
        return InstructorScope::owns($user, $lesson->instructor_id) && $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $lesson->enrollment->student);
    }

    public function create(User $user): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function update(User $user, Lesson $lesson): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $lesson->enrollment->student);
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $lesson->enrollment->student);
    }

    /** Evidentiranje odrzanog termina / prisustva (instruktor samo za svoje termine). */
    public function record(User $user, Lesson $lesson): bool
    {
        return InstructorScope::owns($user, $lesson->instructor_id) && $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }
}
