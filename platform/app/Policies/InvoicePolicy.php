<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class InvoicePolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::BillingRead, Purpose::Billing);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->decide($user, Permission::BillingRead, Purpose::Billing, $invoice->student);
    }

    public function create(User $user): bool
    {
        return $this->decide($user, Permission::BillingManage, Purpose::Billing);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->decide($user, Permission::BillingManage, Purpose::Billing, $invoice->student);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->decide($user, Permission::BillingManage, Purpose::Billing, $invoice->student);
    }
}
