<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Location;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class LocationPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function view(User $user, Location $location): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function update(User $user, Location $location): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function delete(User $user, Location $location): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }
}
