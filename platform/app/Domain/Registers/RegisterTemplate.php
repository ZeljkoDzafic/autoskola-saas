<?php

declare(strict_types=1);

namespace App\Domain\Registers;

use Carbon\CarbonImmutable;

/** Sablon registra za jednu drzavu. Samo BiH ima definisane kolone; ostale dobijaju prazan okvir (bez pravnog sadrzaja). */
interface RegisterTemplate
{
    public function code(): string;

    public function matricnaKnjiga(string $organizationId, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument;

    public function theoryDiary(string $organizationId, ?string $groupLabel, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument;

    public function instructorDiary(string $organizationId, string $instructorId, CarbonImmutable $from, CarbonImmutable $to, ?string $enrollmentId = null): RegisterDocument;
}
