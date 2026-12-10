<?php

declare(strict_types=1);

namespace App\Domain\Registers;

/**
 * Sadrzaj jedne evidencije spreman za CSV/PDF. Uvijek nosi oznaku statusa (NEPOTVRDJENO/INTERNO).
 *
 * @phpstan-type Section array{title: string|null, columns: list<string>, rows: list<list<string>>}
 */
final readonly class RegisterDocument
{
    /**
     * @param  list<array{0: string, 1: string}>  $header  parovi oznaka/vrijednost
     * @param  list<array{title: string|null, columns: list<string>, rows: list<list<string>>}>  $sections
     * @param  list<string>  $notes
     */
    public function __construct(
        public string $type,
        public string $templateCode,
        public string $title,
        public string $stamp,
        public array $header,
        public array $sections,
        public array $notes = [],
        public bool $emptyFrame = false,
    ) {}
}
