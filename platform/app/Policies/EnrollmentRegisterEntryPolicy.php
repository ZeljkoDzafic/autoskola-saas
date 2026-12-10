<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EnrollmentRegisterEntry;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\InstructorScope;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class EnrollmentRegisterEntryPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return ! InstructorScope::restricted($user) && $this->decide($user, Permission::StudentWrite, Purpose::Treatment);
    }

    public function view(User $user, EnrollmentRegisterEntry $entry): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, EnrollmentRegisterEntry $entry): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, EnrollmentRegisterEntry $entry): bool
    {
        return false;
    }
}
