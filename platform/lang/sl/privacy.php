<?php

return [
    'erased_first_name' => 'Izbrisan',
    'erased_last_name' => 'kandidat',
    'legal_note' => 'To je priporočilo za pregled: pravni roki in dolžnost hrambe evidenc niso potrjeni (odvetnik).',
    'mail' => [
        'subject' => [
            'erasure' => 'Izbris računa',
            'export' => 'Izvoz podatkov',
        ],
        'intro' => [
            'erasure' => 'Zahtevali ste izbris računa v aplikaciji Vozačka. Potrdite z odprtjem povezave:',
            'export' => 'Zahtevali ste izvoz podatkov iz aplikacije Vozačka. Potrdite z odprtjem povezave:',
        ],
        'expires' => 'Povezava velja :hours h in jo je mogoče uporabiti enkrat.',
        'ignore' => 'Če zahteve niste oddali, sporočilo prezrite.',
    ],
    'request' => [
        'title' => [
            'erasure' => 'Izbris računa',
            'export' => 'Izvoz podatkov',
        ],
        'intro' => [
            'erasure' => 'Vnesite e-naslov računa. Če račun obstaja, pošljemo povezavo za potrditev. Podatki se anonimizirajo po roku za preklic.',
            'export' => 'Vnesite e-naslov računa. Če račun obstaja, pošljemo povezavo za prenos podatkov.',
        ],
        'send' => 'Pošlji povezavo',
    ],
    'requested' => [
        'title' => 'Preverite e-pošto',
        'body' => 'Če za ta naslov obstaja račun kandidata, smo poslali povezavo za potrditev. Odgovor je enak za vsak naslov.',
    ],
    'confirm' => [
        'title' => [
            'erasure' => 'Izbris računa',
            'export' => 'Izvoz podatkov',
        ],
        'body' => [
            'erasure' => 'Po potrditvi se račun anonimizira čez :days dni; do takrat lahko prekličete. Evidence, ki jih mora šola hraniti, ostanejo brez vaše identitete.',
            'export' => 'S potrditvijo prenesete datoteko z vašimi podatki. Povezavo je mogoče uporabiti samo enkrat.',
        ],
        'button' => [
            'erasure' => 'Potrdi izbris',
            'export' => 'Prenesi podatke',
        ],
    ],
    'scheduled' => [
        'title' => 'Izbris je načrtovan',
        'body' => 'Račun bo anonimiziran :date. Do takrat lahko prekličete v portalu.',
    ],
    'invalid' => [
        'title' => 'Povezava ni veljavna',
        'body' => 'Povezava je potekla, je že uporabljena ali ni veljavna. Oddajte novo zahtevo.',
    ],
    'consent' => [
        'exam_messages' => [
            'text' => 'Soglašam, da mi šola pošilja opomnike in sporočila o izpitu. Soglasje lahko kadar koli prekličem.',
        ],
    ],
    'portal' => [
        'title' => 'Zasebnost',
        'consent_title' => 'Sporočila o izpitu',
        'notice_version' => 'Različica besedila: :version',
        'consent_on' => 'Soglasje dano :date',
        'consent_off' => 'Soglasje ni dano',
        'grant' => 'Dam soglasje',
        'revoke' => 'Prekliči soglasje',
        'export_title' => 'Izvoz podatkov',
        'export_body' => 'Prenesite vse podatke, ki jih hranimo o vas, v obliki JSON.',
        'export' => 'Prenesi podatke',
        'erase_title' => 'Izbris računa',
        'erase_body' => 'Račun se anonimizira po :days dneh; do takrat lahko prekličete.',
        'password' => 'Geslo',
        'phrase' => 'Vpišite OBRISI',
        'erase' => 'Potrdi izbris',
        'pending' => 'Izbris je načrtovan za :date',
        'cancel' => 'Prekliči izbris',
        'bad_password' => 'Napačno geslo.',
        'not_erasable' => 'Tega računa tukaj ni mogoče izbrisati.',
        'scheduled' => 'Izbris je načrtovan.',
        'cancelled' => 'Izbris je preklican.',
        'saved' => 'Nastavitev je shranjena.',
    ],
];
