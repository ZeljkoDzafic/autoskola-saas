<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\PaymentIntent;

/** Lazni gateway za lokalni razvoj i testove; nikad se ne bira u produkciji (vidi AppServiceProvider). Idempotentan po kljucu. */
final class FakeRefundGateway implements RefundGateway
{
    /** @var array<string, string> idempotency key => reference */
    public static array $refunds = [];

    public static ?string $failWith = null;

    public function name(): string
    {
        // Simulira Monri: namjere nastale preko Monri gatewaya moraju odgovarati imenu provajdera.
        return 'monri';
    }

    public function isUsable(): bool
    {
        return true;
    }

    public function refund(PaymentIntent $intent, string $amount, string $currency, string $idempotencyKey): string
    {
        if (self::$failWith !== null) {
            throw new RefundFailedException(self::$failWith);
        }

        return self::$refunds[$idempotencyKey] ??= 'fake-refund-'.substr(hash('sha256', $idempotencyKey), 0, 12);
    }

    public static function reset(): void
    {
        self::$refunds = [];
        self::$failWith = null;
    }
}
