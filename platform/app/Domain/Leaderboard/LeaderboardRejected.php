<?php

declare(strict_types=1);

namespace App\Domain\Leaderboard;

use RuntimeException;

final class LeaderboardRejected extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
