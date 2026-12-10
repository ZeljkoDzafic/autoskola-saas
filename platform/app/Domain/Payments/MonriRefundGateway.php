<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\PaymentIntent;

/**
 * Monri povrat: API poziv NIJE implementiran jer dokumentacija i sandbox oblik nisu potvrdjeni (nepotvrdjeno, Z7). Namjerno ne izmisljamo
 * endpoint ni potpis. Dok se to ne potvrdi, svaki pokusaj baca RefundFailedException('not_confirmed'), a povrat se vrsi rucno u Monri
 * portalu uz rucno evidentiranje.
 */
final class MonriRefundGateway implements RefundGateway
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'monri';
    }

    public function isUsable(): bool
    {
        return ($this->config['enabled'] ?? false) === true && ($this->config['refunds_enabled'] ?? false) === true;
    }

    public function refund(PaymentIntent $intent, string $amount, string $currency, string $idempotencyKey): string
    {
        throw new RefundFailedException('not_confirmed');
    }
}
