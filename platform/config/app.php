<?php

return [
    // Ime proizvoda koje korisnik vidi; repo i interni identifikatori ostaju "autoskola".
    'name' => env('APP_NAME', 'Vozačka'),
    'domain' => env('APP_BRAND_DOMAIN', 'vozacka.net'),
    'timezone' => env('APP_TIMEZONE', 'Europe/Sarajevo'),
    'locale' => env('APP_LOCALE', 'sr'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'sr'),
];
