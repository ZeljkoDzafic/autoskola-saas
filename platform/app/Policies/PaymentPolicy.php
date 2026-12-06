<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class PaymentPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::BillingRead, Purpose::Billing);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->decide($user, Permission::BillingRead, Purpose::Billing, $payment->invoice->student);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::BillingManage, Purpose::Billing);
    }

    public function update(User $user, Payment $payment): bool
    {
        return $this->decide($user, Permission::BillingManage, Purpose::Billing, $payment->invoice->student);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $this->decide($user, Permission::BillingManage, Purpose::Billing, $payment->invoice->student);
    }
}
