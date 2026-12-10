<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Exceptions;

use RuntimeException;

final class ChannelNotConfigured extends RuntimeException
{
    public static function for(string $channel): self
    {
        return new self("Messaging channel [{$channel}] is disabled or not configured.");
    }
}
