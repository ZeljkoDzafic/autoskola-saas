<?php

declare(strict_types=1);

namespace App\Domain\Scheduling\SelfBooking;

use Carbon\CarbonImmutable;

final readonly class Slot
{
    public function __construct(
        public string $instructorId,
        public string $instructorName,
        public string $vehicleId,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}
}
