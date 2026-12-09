<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

final class PersonalAccessToken extends SanctumToken
{
    use HasUuids;

    public static function findToken($token)
    {
        if (str_contains($token, '|') && ! Str::isUuid(Str::before($token, '|'))) {
            return null;
        }

        return parent::findToken($token);
    }
}
