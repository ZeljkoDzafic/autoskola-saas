<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RealExamRecord;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\InstructorScope;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

/** Evidencija pravog ispita (skolska evidencija): unos i izmjena samo osoblje koje nije ograniceno na svoje termine. */
final class RealExamRecordPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function view(User $user, RealExamRecord $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return ! InstructorScope::restricted($user) && $this->viewAny($user);
    }

    public function update(User $user, RealExamRecord $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, RealExamRecord $record): bool
    {
        return $this->create($user);
    }
}
