<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

final class PlanCatalog
{
    public const array LIMITS = ['students', 'instructors', 'vehicles', 'lessons_per_month', 'messages_per_month'];

    public function find(?string $code): ?Plan
    {
        if ($code === null || ! is_array($raw = config('plans.plans.'.$code))) {
            return null;
        }

        $limits = [];
        foreach ((array) ($raw['limits'] ?? []) as $key => $value) {
            $limits[(string) $key] = $value === null ? null : (is_numeric($value) ? (int) $value : 0);
        }
        $strings = static fn (mixed $list): array => array_values(array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : '', (array) $list));
        $rank = $raw['rank'] ?? 0;

        return new Plan($code, is_numeric($rank) ? (int) $rank : 0, $limits, $strings($raw['channels'] ?? []), $strings($raw['features'] ?? []));
    }

    public function free(): Plan
    {
        return $this->find('free') ?? new Plan('free', 0, [], ['email'], []);
    }

    /** Plan skole bez pretplate (podrazumijevano free; nepoznata vrijednost pada na free). */
    public function unsubscribed(): Plan
    {
        $code = config('plans.unsubscribed_plan', 'free');

        return $this->find(is_string($code) ? $code : 'free') ?? $this->free();
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_keys((array) config('plans.plans', []));
    }

    public function graceDays(): int
    {
        return max(0, config()->integer('plans.past_due_grace_days', 7));
    }

    public function trialDays(): int
    {
        return max(1, config()->integer('plans.trial_days', 30));
    }
}
