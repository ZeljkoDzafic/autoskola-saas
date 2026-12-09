<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TestAnswer;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class TestAnswerPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::StudentSelfService);
    }

    public function view(User $user, TestAnswer $answer): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::StudentSelfService, $answer);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService);
    }

    public function update(User $user, TestAnswer $answer): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService, $answer);
    }

    public function delete(User $user, TestAnswer $answer): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService, $answer);
    }
}
