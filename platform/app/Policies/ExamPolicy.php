<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\InstructorScope;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class ExamPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function view(User $user, Exam $exam): bool
    {
        return InstructorScope::owns($user, $exam->instructor_id) && $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $exam->student);
    }

    public function create(User $user): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function update(User $user, Exam $exam): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $exam->student);
    }

    public function delete(User $user, Exam $exam): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $exam->student);
    }
}
