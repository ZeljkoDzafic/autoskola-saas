<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TheoryClassAttendee;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class TheoryClassAttendeePolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function view(User $user, TheoryClassAttendee $attendee): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $attendee);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function update(User $user, TheoryClassAttendee $attendee): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $attendee);
    }

    public function delete(User $user, TheoryClassAttendee $attendee): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $attendee);
    }
}
