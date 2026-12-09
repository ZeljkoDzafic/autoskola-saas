<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\QuestionBank;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class QuestionBankPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function view(User $user, QuestionBank $bank): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $bank);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function update(User $user, QuestionBank $bank): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $bank);
    }

    public function delete(User $user, QuestionBank $bank): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling, $bank);
    }
}
