<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use RuntimeException;

final class PlanLimitExceeded extends RuntimeException
{
    public function __construct(public readonly string $limit, public readonly ?int $max, public readonly string $plan)
    {
        parent::__construct(__('plans.exceeded', ['limit' => __('plans.limits.'.$limit), 'max' => (string) $max, 'plan' => $plan]));
    }
}
