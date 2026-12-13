<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DrivingSession;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\InstructorScope;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

/** Voznja u stvarnom autu: instruktor vidi i mijenja samo svoje zapise; potpisan zapis se ne mijenja. */
final class DrivingSessionPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function view(User $user, DrivingSession $record): bool
    {
        return $this->viewAny($user) && InstructorScope::owns($user, $record->instructor_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, DrivingSession $record): bool
    {
        return ! $record->isSigned() && $this->view($user, $record);
    }

    public function delete(User $user, DrivingSession $record): bool
    {
        return ! InstructorScope::restricted($user) && ! $record->isSigned() && $this->viewAny($user);
    }
}
