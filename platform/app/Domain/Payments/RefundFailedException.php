<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use RuntimeException;

/** Povrat nije izvrsen. `reason` je kratak kod (not_confirmed, declined, unavailable, ...), bez osjetljivih podataka. */
final class RefundFailedException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
