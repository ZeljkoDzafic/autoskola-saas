<?php

declare(strict_types=1);

namespace App\Support;

/** Ime proizvoda koje vidi korisnik (Vozačka, vozacka.net); interni identifikatori ostaju "autoskola". */
final class Brand
{
    public static function name(): string
    {
        return (string) config('app.name');
    }

    public static function domain(): string
    {
        return (string) config('app.domain');
    }

    /** Potpis za e-poštu, npr. "— Vozačka (vozacka.net)". */
    public static function signature(): string
    {
        return "\n\n— ".self::name().' ('.self::domain().')';
    }
}
