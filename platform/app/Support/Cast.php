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
}
