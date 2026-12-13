<?php

return [
    'title' => 'Napredek kandidata',
    'readonly' => 'samo pregled, nič se ne da spremeniti',
    'valid_until' => 'Dostop velja do :date.',
    'staff' => [
        'invite' => 'Dostop za starša',
        'legal' => 'Dostop je samo za mladoletne kandidate, samo za branje in časovno omejen. Pravna podlaga in meja polnoletnosti nista potrjeni (odvetnik).',
        'name' => 'Ime starša ali skrbnika',
        'relationship' => 'Odnos',
        'parent' => 'Starš',
        'legal_guardian' => 'Zakoniti skrbnik',
        'basis' => 'Podlaga za privolitev',
        'written_on_file' => 'Pisna privolitev v dosjeju',
        'in_person' => 'Osebno v šoli',
        'consent' => 'Potrjujem, da imam zabeleženo privolitev starša ali skrbnika in kandidata.',
        'notify_deadlines' => 'Pošiljaj staršu obvestila o rokih po e-pošti',
        'notify_deadlines_hint' => 'Zahteva vpisan e-naslov in zabeleženo soglasje; sporočilo ne vsebuje vrste roka.',
        'created' => 'Povezava je ustvarjena, prikazana je samo zdaj. Pošljite jo staršu:',
        'revoke' => 'Prekliči dostop starša',
        'revoked' => 'Dostop je preklican.',
        'rejected' => [
            'not_minor' => 'Kandidat ni mladoleten ali nima datuma rojstva.',
            'invalid' => 'Podatki niso veljavni.',
            'email_required' => 'Za obvestila o rokih je potreben veljaven e-naslov starša.',
        ],
    ],
];
