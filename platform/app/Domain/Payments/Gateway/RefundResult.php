<?php

declare(strict_types=1);

namespace App\Domain\Payments\Gateway;

final class RefundResult
{
    public function __construct(public readonly string $reference, public readonly int $amountMinor) {}
}
