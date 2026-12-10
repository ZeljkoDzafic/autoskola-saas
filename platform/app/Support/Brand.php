<?php

declare(strict_types=1);

namespace App\Support;

/** Ime proizvoda koje vidi korisnik (Vozačka, vozacka.net); interni identifikatori ostaju "autoskola". */
final class Brand
{
    public static function name(): string
    {
        return config()->string('app.name');
    }

    public static function domain(): string
    {
        return config()->string('app.domain');
    }

    /** Potpis za e-poštu, npr. "— Vozačka (vozacka.net)". */
    public static function signature(): string
    {
        return "\n\n— ".self::name().' ('.self::domain().')';
    }
}
