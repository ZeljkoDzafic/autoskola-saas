<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\VehicleFuelRecord;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class VehicleFuelRecordPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function view(User $user, VehicleFuelRecord $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, VehicleFuelRecord $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, VehicleFuelRecord $record): bool
    {
        return $this->viewAny($user);
    }
}
