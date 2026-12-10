<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\PaymentIntent;

interface RefundGateway
{
    public function name(): string;

    /** Povrat je moguc samo kad je gateway ukljucen I potvrdjen; inace se nikad ne poziva. */
    public function isUsable(): bool;

    /**
     * Vraca cijeli iznos namjere. `$idempotencyKey` je isti pri ponovnom pokusaju istog povrata.
     *
     * @return string referenca povrata kod provajdera
     *
     * @throws RefundFailedException
     */
    public function refund(PaymentIntent $intent, string $amount, string $currency, string $idempotencyKey): string;
}
