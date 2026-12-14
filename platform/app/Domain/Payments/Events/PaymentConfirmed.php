<?php

declare(strict_types=1);

namespace App\Domain\Payments\Events;

/**
 * 'payment.confirmed' - uplata pretplate je potvrdjena (rucno od platformskog admina ili potpisanim webhookom).
 * Hook za fiskalni/racunovodstveni sloj; fiskalizacija B2B racuna je otvoreno pitanje i ovdje se NE rjesava.
 * Nosi samo identifikatore i iznos, nikad tajne ni sirovo tijelo webhooka.
 */
final class PaymentConfirmed
{
    public const string NAME = 'payment.confirmed';

    public function __construct(
        public readonly string $paymentId,
        public readonly string $organizationId,
        public readonly string $driver,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly string $referenceNumber,
        public readonly ?string $confirmedByUserId,
    ) {}
}
