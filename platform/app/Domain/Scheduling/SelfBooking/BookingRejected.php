<?php

declare(strict_types=1);

namespace App\Domain\Scheduling\SelfBooking;

use RuntimeException;

/** Razlog odbijanja je kljuc prevoda `booking.errors.*`. */
final class BookingRejected extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
