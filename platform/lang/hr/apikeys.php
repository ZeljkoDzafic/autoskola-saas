<?php

return [
    'title' => 'API pristup',
    'create' => 'Novi ključ',
    'name' => 'Naziv',
    'scopes' => 'Dozvole',
    'lifetime' => 'Vrijedi (dana)',
    'prefix' => 'Prefiks',
    'expires' => 'Ističe',
    'last_used' => 'Zadnja upotreba',
    'rotate' => 'Rotiraj',
    'revoke' => 'Opozovi',
    'revoked' => 'opozvan',
    'expired' => 'istekao',
    'rotate_confirm' => 'Rotacijom nastaje novi ključ; stari vrijedi još 24 h. Nastaviti?',
    'revoke_confirm' => 'Opozvani ključ odmah prestaje da radi. Nastaviti?',
    'secret_title' => 'Novi ključ',
    'secret_hint' => 'Ključ se prikazuje samo sada i ne može se ponovno pročitati. Spremite ga na sigurno mjesto.',
    'dismiss' => 'Sakrij',
    'not_in_plan' => 'API pristup nije uključen u plan škole.',
    'docs' => [
        'title' => 'Vozačka API dokumentacija',
        'intro' => 'Read-only API škole za partnere. Dokumentacija se generiše iz OpenAPI ugovora.',
        'auth' => 'Autentikacija: ključ škole u zaglavlju Authorization: Bearer ili X-Api-Key. Svaki ključ ima dozvole, rok valjanosti i ograničenje broja zahtjeva.',
        'raw' => 'OpenAPI ugovor (YAML)',
    ],
];
