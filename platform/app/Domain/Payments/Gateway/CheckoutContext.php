<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway;

final class CheckoutContext
{
    public function __construct(
        public readonly string $successUrl,
        public readonly string $cancelUrl,
        public readonly string $callbackUrl,
        public readonly string $description,
        public readonly ?string $customerEmail = null,
        public readonly string $customerName = 'Skola',
        public readonly string $locale = 'sr',
    ) {}
}
