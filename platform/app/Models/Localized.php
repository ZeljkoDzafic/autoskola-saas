<?php

declare(strict_types=1);

namespace App\Models;

/** Prijevod polja sadrzaja ucenja: trazeni jezik ako postoji i nije prazan, inace izvorni tekst (srpski). */
final class Localized
{
    /** @param array<string, array<string, string>>|null $translations */
    public static function pick(?array $translations, string $locale, string $field, string $fallback): string
    {
        $value = $translations[$locale][$field] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : $fallback;
    }
}
