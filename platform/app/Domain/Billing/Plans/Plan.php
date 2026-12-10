<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

/** Jedan plan iz config/plans.php. */
final readonly class Plan
{
    /**
     * @param  array<string, int|null>  $limits
     * @param  list<string>  $channels
     * @param  list<string>  $features
     */
    public function __construct(public string $code, public int $rank, public array $limits, public array $channels, public array $features) {}

    /** null = bez ogranicenja; nepoznat limit se tumaci kao 0 (fail-closed). */
    public function limit(string $key): ?int
    {
        return array_key_exists($key, $this->limits) ? $this->limits[$key] : 0;
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features, true);
    }

    public function allowsChannel(string $channel): bool
    {
        return $channel === 'email' || in_array($channel, $this->channels, true);
    }
}
