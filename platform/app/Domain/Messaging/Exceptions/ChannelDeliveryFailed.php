<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Exceptions;

use RuntimeException;

/** Poruka namjerno ne sadrzi primaoca ni tekst poruke. */
final class ChannelDeliveryFailed extends RuntimeException
{
    public static function for(string $channel, string $reason): self
    {
        return new self("Messaging channel [{$channel}] delivery failed: {$reason}.");
    }
}
