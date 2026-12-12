<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SimulatorAssignment;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

/** Dodjela scenarija i pregled rezultata simulatora: osoblje sa dozvolom za termine (instruktor, admin, recepcija). */
final class SimulatorAssignmentPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function view(User $user, SimulatorAssignment $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, SimulatorAssignment $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, SimulatorAssignment $record): bool
    {
        return $this->viewAny($user);
    }
}
