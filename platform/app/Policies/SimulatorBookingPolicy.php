<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SimulatorBooking;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class SimulatorBookingPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function view(User $user, SimulatorBooking $booking): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling, $booking);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling);
    }

    public function update(User $user, SimulatorBooking $booking): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling, $booking);
    }

    public function delete(User $user, SimulatorBooking $booking): bool
    {
        return $this->decide($user, Permission::VehicleManage, Purpose::Scheduling, $booking);
    }
}
