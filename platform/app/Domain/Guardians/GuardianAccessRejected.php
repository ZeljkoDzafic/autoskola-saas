<?php

declare(strict_types=1);

namespace App\Domain\Guardians;

use RuntimeException;

final class GuardianAccessRejected extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
