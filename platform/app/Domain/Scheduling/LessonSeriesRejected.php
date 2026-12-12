<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use RuntimeException;

final class LessonSeriesRejected extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
