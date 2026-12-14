<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway;

/** Verifikovan (potpisan) dogadjaj provajdera, preveden u zajednicki oblik. */
final class WebhookEvent
{
    public const SUCCEEDED = 'payment.succeeded';

    public const FAILED = 'payment.failed';

    public function __construct(
        public readonly string $eventId,
        public readonly string $type,
        public readonly string $orderReference,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly ?string $providerReference = null,
    ) {}
}
