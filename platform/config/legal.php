<?php

declare(strict_types=1);

/*
 | Javne pravne stranice: /uslovi-koristenja, /politika-privatnosti, /politika-kolacica, /obrada-podataka,
 | /pravne-informacije, /zahtjev-podataka (docs/LEGAL.md).
 |
 | `reviewed` (LEGAL_REVIEWED, zadano FALSE) se postavlja na true TEK poslije pisanog odobrenja advokata.
 | Dok je false: svaka pravna stranica prikazuje baner "Nacrt dokumenta, nije pravno pregledan", ima meta
 | noindex i (u produkciji) admin paneli prikazuju upozorenje. Klauzule koje traže advokata nose vidljivu
 | oznaku `pending_tag` u tekstu; ona ostaje dok advokat ne potvrdi tekst, nezavisno od zastavice.
 */
return [
    'reviewed' => (bool) env('LEGAL_REVIEWED', false),

    // Verzija paketa dokumenata; zapisuje se uz pristanak pri registraciji (tabela legal_acceptances).
    // Povećati kad se tekst bitno promijeni (korisnik ponovo prihvata).
    'version' => '2026-12-draft-1',
    'updated_at' => '2026-12-14',

    'pending_tag' => '[ČEKA PRAVNI PREGLED]',
    'verify_tag' => '[PROVJERA]',

    // Podaci o izdavaocu (stranica /pravne-informacije). Zadane vrijednosti su iste kao u repoima Moj Zubar i
    // NađiTermin (Technetis s.p.); vlasnik ih potvrđuje prije objave [PROVJERA]. Prazno = "[POPUNITI]".
    'company' => [
        'name' => env('LEGAL_COMPANY_NAME') ?: '„TECHNETIS“ Željko Džafić s.p.',
        'address' => env('LEGAL_COMPANY_ADDRESS') ?: 'Starine Novaka 12, 78000 Banja Luka, Bosna i Hercegovina',
        'id_number' => env('LEGAL_COMPANY_ID') ?: '4509320950001',
        'vat_number' => env('LEGAL_COMPANY_VAT'),
        'registration' => env('LEGAL_COMPANY_REGISTRATION'),
        'representative' => env('LEGAL_COMPANY_REPRESENTATIVE'),
        'email' => env('LEGAL_COMPANY_EMAIL') ?: 'office@technetis.net',
        'phone' => env('LEGAL_COMPANY_PHONE') ?: '+387 51 462 792',
    ],

    // Kontakt za zahtjeve ispitanika, ispravke i uklanjanje iz imenika, prijavu povrede.
    'privacy_email' => env('LEGAL_PRIVACY_EMAIL') ?: (env('LEGAL_COMPANY_EMAIL') ?: 'office@technetis.net'),

    // Interna pretpostavka roka odgovora na zahtjev za ispravku/uklanjanje (dani) [PROVJERA, advokat].
    'request_response_days' => (int) env('LEGAL_REQUEST_RESPONSE_DAYS', 30),

    // Hosting i mrežna infrastruktura nisu vidljivi iz konfiguracije aplikacije; navedeni su prema deploy
    // dokumentaciji (docs/deploy-coolify.md). Regije se potvrđuju prije objave (docs/LEGAL.md).
    'hosting' => array_values(array_filter(array_map('trim', explode(',', (string) env('LEGAL_HOSTING_PROVIDERS', 'hetzner,cloudflare'))))),
];
