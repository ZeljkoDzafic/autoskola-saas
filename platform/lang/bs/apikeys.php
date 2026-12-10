<?php

return [
    'title' => 'API pristup',
    'create' => 'Novi ključ',
    'name' => 'Naziv',
    'scopes' => 'Dozvole',
    'lifetime' => 'Važi (dana)',
    'prefix' => 'Prefiks',
    'expires' => 'Ističe',
    'last_used' => 'Zadnja upotreba',
    'rotate' => 'Rotiraj',
    'revoke' => 'Opozovi',
    'revoked' => 'opozvan',
    'expired' => 'istekao',
    'rotate_confirm' => 'Rotacijom nastaje novi ključ; stari važi još 24 h. Nastaviti?',
    'revoke_confirm' => 'Opozvani ključ odmah prestaje da radi. Nastaviti?',
    'secret_title' => 'Novi ključ',
    'secret_hint' => 'Ključ se prikazuje samo sada i ne može se ponovo pročitati. Sačuvajte ga na sigurnom mjestu.',
    'dismiss' => 'Sakrij',
    'not_in_plan' => 'API pristup nije uključen u plan škole.',
    'docs' => [
        'title' => 'Vozačka API dokumentacija',
        'intro' => 'Read-only API škole za partnere. Dokumentacija se generiše iz OpenAPI ugovora.',
        'auth' => 'Autentikacija: ključ škole u zaglavlju Authorization: Bearer ili X-Api-Key. Svaki ključ ima dozvole, rok važenja i ograničenje broja zahtjeva.',
        'raw' => 'OpenAPI ugovor (YAML)',
    ],
];
