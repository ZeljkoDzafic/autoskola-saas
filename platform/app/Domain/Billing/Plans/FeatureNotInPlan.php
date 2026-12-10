<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use RuntimeException;

final class FeatureNotInPlan extends RuntimeException
{
    public function __construct(public readonly string $feature, public readonly string $plan)
    {
        parent::__construct(__('plans.not_in_plan', ['feature' => __('plans.features.'.$feature), 'plan' => $plan]));
    }
}
