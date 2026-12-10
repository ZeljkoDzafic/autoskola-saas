<?php

declare(strict_types=1);

namespace App\Domain\Registers;

use App\Domain\Registers\Templates\BihTemplate;
use App\Domain\Registers\Templates\EmptyFrameTemplate;

/** Registar sablona po drzavi (ISO 3166-1 alpha-2). BiH prvi; ostalo prazan okvir do pravnog pregleda. */
final class RegisterTemplates
{
    public static function forCountry(string $countryCode): RegisterTemplate
    {
        return match (strtoupper($countryCode)) {
            'BA' => new BihTemplate,
            default => new EmptyFrameTemplate($countryCode),
        };
    }
}
