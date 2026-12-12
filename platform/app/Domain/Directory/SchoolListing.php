<?php

declare(strict_types=1);

namespace App\Domain\Directory;

/** Jedna škola u javnom imeniku, sa javnim brojkama za rangiranje (serijalizuje se i u JSON API). */
final class SchoolListing
{
    /** @param list<string> $categories */
    public function __construct(
        public readonly string $id,
        public readonly string $public_name,
        public readonly string $legal_name,
        public readonly string $country_code,
        public readonly ?string $city,
        public readonly string $created_at,
        public readonly int $rating_count,
        public readonly ?float $rating_avg,
        public readonly ?float $score,
        public readonly int $exams_total,
        public readonly ?float $pass_rate,
        public readonly array $categories,
        public readonly ?string $description = null,
        public readonly ?string $contact_phone = null,
        public readonly ?string $contact_email = null,
        public readonly ?string $opening_hours = null,
        public readonly bool $verified = false,
        public readonly ?float $price_from = null,
        public readonly ?string $price_currency = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly ?float $distance_km = null,
    ) {}
}
