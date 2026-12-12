<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use RuntimeException;

/** Rezultat sesije je odbijen: `errors` su po polju, `status` HTTP status (422 neispravno, 409 sukob idempotentnosti). */
final class SessionRejected extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(public readonly string $reason, public readonly array $errors = [], public readonly int $status = 422)
    {
        parent::__construct($reason);
    }
}
