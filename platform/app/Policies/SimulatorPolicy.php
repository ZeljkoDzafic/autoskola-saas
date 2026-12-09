<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Simulator;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class SimulatorPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function view(User $user, Simulator $simulator): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling, $simulator);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function update(User $user, Simulator $simulator): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling, $simulator);
    }

    public function delete(User $user, Simulator $simulator): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling, $simulator);
    }
}
