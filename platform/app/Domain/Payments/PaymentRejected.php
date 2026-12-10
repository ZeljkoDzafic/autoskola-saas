<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use RuntimeException;

final class PaymentRejected extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
