<?php

return [
    'title' => 'Napredak polaznika',
    'readonly' => 'samo pregled, ništa se ne može promijeniti',
    'valid_until' => 'Pristup vrijedi do :date.',
    'staff' => [
        'invite' => 'Pristup za roditelja',
        'legal' => 'Pristup je samo za maloljetne polaznike, samo za čitanje i s rokom. Pravna osnova i granica punoljetnosti nisu potvrđene (odvjetnik).',
        'name' => 'Ime roditelja ili skrbnika',
        'relationship' => 'Odnos',
        'parent' => 'Roditelj',
        'legal_guardian' => 'Zakonski skrbnik',
        'basis' => 'Osnova privole',
        'written_on_file' => 'Pisana privola u dosjeu',
        'in_person' => 'Osobno u školi',
        'consent' => 'Potvrđujem da imam zabilježenu privolu roditelja ili skrbnika i polaznika.',
        'created' => 'Poveznica je izrađena, prikazuje se samo sada. Pošaljite je roditelju:',
        'revoke' => 'Opozovi pristup roditelja',
        'revoked' => 'Pristup je opozvan.',
        'rejected' => [
            'not_minor' => 'Polaznik nije maloljetan ili nema datum rođenja.',
            'invalid' => 'Podaci nisu ispravni.',
        ],
    ],
];
