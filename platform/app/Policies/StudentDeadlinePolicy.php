<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StudentDeadline;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class StudentDeadlinePolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment);
    }

    public function view(User $user, StudentDeadline $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::StudentWrite, Purpose::Treatment);
    }

    public function update(User $user, StudentDeadline $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, StudentDeadline $record): bool
    {
        return $this->create($user);
    }
}
