<?php

// Privatnost polaznika (brisanje i izvoz naloga, marketinski pristanak, retention). Vrijednosti su PREPORUKE za ljudski pregled;
// pravni rokovi i obaveze cuvanja nisu potvrdjeni (advokat).
return [
    // Dani izmedju potvrde zahtjeva i stvarne anonimizacije (u tom roku polaznik moze opozvati zahtjev).
    'erasure_grace_days' => (int) env('PRIVACY_ERASURE_GRACE_DAYS', 14),

    // Rok vazenja jednokratne veze iz e-maila (sati) i najvise zahtjeva po adresi na sat (isti odgovor, bez otkrivanja).
    'link_ttl_hours' => 24,
    'requests_per_hour' => 3,

    // Da li anonimizacija brise i licne podatke iz maticne knjige (otac, mjesto rodjenja, adresa). Podrazumijevano NE: zakonska
    // obaveza cuvanja maticne knjige nije potvrdjena (Z4), pa se ti podaci ostavljaju do pisanog odgovora advokata.
    'erasure_clears_register_entries' => (bool) env('PRIVACY_ERASURE_CLEARS_REGISTER', false),

    // Poruke o ispitu (podsjetnici i pozivi) idu samo uz aktivan pristanak "exam_messages". Konzervativno podrazumijevano ukljuceno.
    'exam_messages_require_consent' => (bool) env('PRIVACY_EXAM_MESSAGES_REQUIRE_CONSENT', true),

    // Retention pregled (mjeseci): samo izvjestaj, nikad automatsko brisanje. Rokovi su placeholderi dok pravni pregled nije gotov.
    'retention' => [
        'message_log' => ['months' => 12, 'legal' => 'operational'],
        'messaging_link_codes' => ['months' => 1, 'legal' => 'operational'],
        'guardian_links' => ['months' => 3, 'legal' => 'operational'],
        'account_requests' => ['months' => 12, 'legal' => 'operational'],
        'inactive_students' => ['months' => 60, 'legal' => 'unconfirmed'],
    ],
];
