<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class QuestionPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function view(User $user, Question|QuestionOption $question): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $question);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function update(User $user, Question|QuestionOption $question): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $question);
    }

    public function delete(User $user, Question|QuestionOption $question): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $question);
    }
}
