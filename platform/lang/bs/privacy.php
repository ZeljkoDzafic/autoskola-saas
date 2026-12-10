<?php

return [
    'erased_first_name' => 'Obrisan',
    'erased_last_name' => 'polaznik',
    'legal_note' => 'Ovo je preporuka za pregled: pravni rokovi i obaveza čuvanja evidencija nisu potvrđeni (advokat).',
    'mail' => [
        'subject' => [
            'erasure' => 'Brisanje naloga',
            'export' => 'Izvoz podataka',
        ],
        'intro' => [
            'erasure' => 'Zatražili ste brisanje naloga u aplikaciji Vozačka. Potvrdite otvaranjem veze:',
            'export' => 'Zatražili ste izvoz podataka iz aplikacije Vozačka. Potvrdite otvaranjem veze:',
        ],
        'expires' => 'Veza važi :hours h i može se iskoristiti jednom.',
        'ignore' => 'Ako zahtjev niste podnijeli, zanemarite ovu poruku.',
    ],
    'request' => [
        'title' => [
            'erasure' => 'Brisanje naloga',
            'export' => 'Izvoz podataka',
        ],
        'intro' => [
            'erasure' => 'Unesite e-adresu naloga. Ako nalog postoji, poslaćemo vezu za potvrdu. Podaci se anonimizuju nakon roka za opoziv.',
            'export' => 'Unesite e-adresu naloga. Ako nalog postoji, poslaćemo vezu za preuzimanje podataka.',
        ],
        'send' => 'Pošalji vezu',
    ],
    'requested' => [
        'title' => 'Provjerite e-poštu',
        'body' => 'Ako za ovu adresu postoji nalog polaznika, poslali smo vezu za potvrdu. Odgovor je isti za svaku adresu.',
    ],
    'confirm' => [
        'title' => [
            'erasure' => 'Brisanje naloga',
            'export' => 'Izvoz podataka',
        ],
        'body' => [
            'erasure' => 'Nakon potvrde nalog se anonimizuje za :days dana; do tada možete opozvati zahtjev. Evidencije koje škola mora čuvati ostaju bez vašeg identiteta.',
            'export' => 'Potvrdom se preuzima datoteka sa vašim podacima. Veza se može iskoristiti samo jednom.',
        ],
        'button' => [
            'erasure' => 'Potvrdi brisanje',
            'export' => 'Preuzmi podatke',
        ],
    ],
    'scheduled' => [
        'title' => 'Brisanje je zakazano',
        'body' => 'Nalog će biti anonimizovan :date. Do tada možete opozvati zahtjev u portalu.',
    ],
    'invalid' => [
        'title' => 'Veza nije važeća',
        'body' => 'Veza je istekla, već je iskorištena ili nije ispravna. Podnesite novi zahtjev.',
    ],
    'consent' => [
        'exam_messages' => [
            'text' => 'Pristajem da mi škola šalje podsjetnike i poruke o ispitu. Pristanak možete opozvati u svakom trenutku.',
        ],
    ],
    'portal' => [
        'title' => 'Privatnost',
        'consent_title' => 'Poruke o ispitu',
        'notice_version' => 'Verzija teksta: :version',
        'consent_on' => 'Pristanak dat :date',
        'consent_off' => 'Pristanak nije dat',
        'grant' => 'Dajem pristanak',
        'revoke' => 'Opozovi pristanak',
        'export_title' => 'Izvoz podataka',
        'export_body' => 'Preuzmite sve podatke koje o vama čuvamo u JSON formatu.',
        'export' => 'Preuzmi podatke',
        'erase_title' => 'Brisanje naloga',
        'erase_body' => 'Nalog se anonimizuje nakon :days dana; do tada možete opozvati zahtjev.',
        'password' => 'Lozinka',
        'phrase' => 'Upišite OBRISI',
        'erase' => 'Potvrdi brisanje',
        'pending' => 'Brisanje je zakazano za :date',
        'cancel' => 'Opozovi brisanje',
        'bad_password' => 'Pogrešna lozinka.',
        'not_erasable' => 'Ovaj nalog se ne može obrisati ovdje.',
        'scheduled' => 'Brisanje je zakazano.',
        'cancelled' => 'Brisanje je opozvano.',
        'saved' => 'Postavka je sačuvana.',
    ],
];
