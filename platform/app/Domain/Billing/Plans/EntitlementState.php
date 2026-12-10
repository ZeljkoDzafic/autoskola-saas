<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use Carbon\CarbonImmutable;

/**
 * Stvarno vazeci plan skole i razlog. status: none, unknown_plan, trial, trial_expired, active, past_due, lapsed, cancelled.
 * Samo trial, active i past_due (u odgodi) zadrzavaju placeni plan; sve ostalo pada na free (fail-closed).
 */
final readonly class EntitlementState
{
    public function __construct(public Plan $plan, public string $status, public ?CarbonImmutable $periodEnd, public ?string $subscribedPlanCode) {}

    public function isDegraded(): bool
    {
        return $this->subscribedPlanCode !== null && $this->subscribedPlanCode !== $this->plan->code;
    }
}
