<?php

// Domaćini (TRUSTED_HOSTS) se zadaju kao lista domena; ovdje se pretvaraju u regex obrasce.
$trusted = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', '')))));

return [
    // Ime proizvoda koje korisnik vidi; repo i interni identifikatori ostaju "autoskola".
    'name' => env('APP_NAME', 'Vozačka'),
    // Kanonski domen proizvoda: ICS UID, potpisi poruka, preusmjerenje www -> apex.
    'domain' => env('APP_BRAND_DOMAIN', 'vozacka.net'),
    // Stari hostovi koji se trajno (301) preusmjeravaju na kanonski domen.
    'legacy_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('LEGACY_HOSTS', 'autoskola.technetis.net'))))),
    // Dozvoljeni hostovi (prazno = bez ograničenja, npr. lokalno). Healthcheck host se uvijek dodaje.
    'trusted_hosts' => $trusted === [] ? [] : array_map(
        static fn (string $host): string => '^'.preg_quote($host, '#').'$',
        array_values(array_unique([...$trusted, '127.0.0.1', 'localhost'])),
    ),
    'timezone' => env('APP_TIMEZONE', 'Europe/Sarajevo'),
    'locale' => env('APP_LOCALE', 'sr'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'sr'),
];
