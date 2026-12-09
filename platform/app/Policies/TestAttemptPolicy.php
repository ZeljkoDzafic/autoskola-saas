<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TestAttempt;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class TestAttemptPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::StudentSelfService);
    }

    public function view(User $user, TestAttempt $attempt): bool
    {
        return $this->decide($user, Permission::StudentRead, Purpose::StudentSelfService, $attempt);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService);
    }

    public function update(User $user, TestAttempt $attempt): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService, $attempt);
    }

    public function delete(User $user, TestAttempt $attempt): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::StudentSelfService, $attempt);
    }
}
