<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Jednokratni kratkotrajni kodovi za pokretanje simulatora (SSO bez tajni u klijentu). Kod se pamti samo kao SHA-256 kljuc u kesu,
 * vazi nekoliko minuta i trosi se pri prvoj razmjeni. `portal` kod se mijenja za token (ability simulator); `station` kod nosi
 * polaznika i dodjelu za kokpit stanicu.
 */
final class LaunchCodes
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function issue(string $kind, array $payload): string
    {
        $code = Str::random(40);
        Cache::put($this->key($kind, $code), $payload, now()->addSeconds(max(30, config()->integer('simulator.launch_code_ttl_seconds', 300))));

        return $code;
    }

    /** @return array<string, mixed>|null null kad kod ne postoji, je istekao ili je vec iskoristen */
    public function redeem(string $kind, string $code): ?array
    {
        if (preg_match('/^[A-Za-z0-9]{40}$/', $code) !== 1) {
            return null;
        }
        $payload = Cache::pull($this->key($kind, $code));

        if (! is_array($payload)) {
            return null;
        }

        /** @var array<string, mixed> $payload */
        return $payload;
    }

    private function key(string $kind, string $code): string
    {
        return 'sim-launch:'.$kind.':'.hash('sha256', $code);
    }
}
