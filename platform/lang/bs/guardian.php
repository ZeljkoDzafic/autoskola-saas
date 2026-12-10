<?php

return [
    'title' => 'Napredak polaznika',
    'readonly' => 'samo pregled, ništa se ne može promijeniti',
    'valid_until' => 'Pristup važi do :date.',
    'staff' => [
        'invite' => 'Pristup za roditelja',
        'legal' => 'Pristup je samo za maloljetne polaznike, samo za čitanje i s rokom. Pravni osnov i granica punoljetstva nisu potvrđeni (advokat).',
        'name' => 'Ime roditelja ili staratelja',
        'relationship' => 'Odnos',
        'parent' => 'Roditelj',
        'legal_guardian' => 'Zakonski staratelj',
        'basis' => 'Osnov pristanka',
        'written_on_file' => 'Pisani pristanak u dosjeu',
        'in_person' => 'Lično u školi',
        'consent' => 'Potvrđujem da imam zabilježen pristanak roditelja ili staratelja i polaznika.',
        'created' => 'Veza je kreirana, prikazuje se samo sada. Pošaljite je roditelju:',
        'revoke' => 'Opozovi pristup roditelja',
        'revoked' => 'Pristup je opozvan.',
        'rejected' => [
            'not_minor' => 'Polaznik nije maloljetan ili nema datum rođenja.',
            'invalid' => 'Podaci nisu ispravni.',
        ],
    ],
];
