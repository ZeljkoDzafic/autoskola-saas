<?php

declare(strict_types=1);

namespace App\Domain\Registers\Templates;

use App\Domain\Registers\RegisterDocument;
use App\Domain\Registers\RegisterStamp;
use App\Domain\Registers\RegisterTemplate;
use App\Models\Organization;
use Carbon\CarbonImmutable;

/**
 * Prazan okvir za drzave bez potvrdjenog propisa u ovom sistemu: naslov, skola, razdoblje i napomena.
 * Namjerno bez kolona i bez redova - nema tvrdnji o obaveznom sadrzaju dok pravni pregled za drzavu nije gotov.
 */
final class EmptyFrameTemplate implements RegisterTemplate
{
    public function __construct(private readonly string $countryCode) {}

    public function code(): string
    {
        return 'EMPTY-'.strtoupper($this->countryCode);
    }

    public function matricnaKnjiga(string $organizationId, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument
    {
        return $this->frame('matricna', 'registers.matricna.title', $organizationId, $from, $to);
    }

    public function theoryDiary(string $organizationId, ?string $groupLabel, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument
    {
        return $this->frame('teorija', 'registers.theory.title', $organizationId, $from, $to);
    }

    public function instructorDiary(string $organizationId, string $instructorId, CarbonImmutable $from, CarbonImmutable $to, ?string $enrollmentId = null): RegisterDocument
    {
        return $this->frame('instruktor', 'registers.instructor.title', $organizationId, $from, $to);
    }

    private function frame(string $type, string $titleKey, string $organizationId, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument
    {
        $school = Organization::query()->whereKey($organizationId)->value('legal_name') ?? '';

        return new RegisterDocument(
            type: $type,
            templateCode: $this->code(),
            title: (string) __($titleKey),
            stamp: RegisterStamp::for($organizationId),
            header: [
                [(string) __('registers.school'), (string) $school],
                [(string) __('registers.period'), $from->format('d.m.Y.').' - '.$to->format('d.m.Y.')],
            ],
            sections: [],
            notes: [(string) __('registers.empty_frame_note', ['country' => strtoupper($this->countryCode)])],
            emptyFrame: true,
        );
    }
}
