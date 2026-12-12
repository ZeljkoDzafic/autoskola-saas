<?php

declare(strict_types=1);

namespace App\Support;

/** Sigurni kastovi iz mixed (rezultati DB upita i validacije) za strogu statičku analizu. */
final class Cast
{
    public static function str(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    public static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    public static function float(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    /** Cijela vrijednost iz konfiguracije (mixed) uz zadanu vrijednost. */
    public static function config(string $key, int $default): int
    {
        return self::int(config($key, $default));
    }

    /** @return list<int> nenegativni cijeli brojevi iz konfiguracione liste */
    public static function configInts(string $key): array
    {
        $out = [];
        foreach ((array) config($key, []) as $value) {
            if (is_numeric($value) && (int) $value >= 0) {
                $out[] = (int) $value;
            }
        }

        return $out;
    }
}
