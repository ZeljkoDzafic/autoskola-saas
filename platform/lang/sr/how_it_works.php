<?php

/* Public "How it works" page (/kako-radi). Source language. */

return [
    'meta_title' => ':brand: kako radi, koraci za kandidate i auto-škole',
    'meta_description' => 'Korak po korak: kako kandidat pronalazi auto-školu, uči teoriju, vežba na probnim testovima i simulatoru i zakazuje vožnju, a škola vodi kandidate i serije termina. Sa ekranima iz demo okruženja.',
    'og_image_alt' => ':brand',
    'eyebrow' => 'Kako radi',
    'title' => 'Od upisa do ispita, korak po korak',
    'lead' => ':brand ima dva ulaza: portal za kandidate i radni prostor za auto-školu. Izaberite svoj i pogledajte kako izgleda rad, sa ekranima iz demo okruženja.',
    'demo_note' => 'Svi ekrani su iz demo okruženja sa izmišljenim podacima, snimljeni na telefonu.',
    'jump_label' => 'Izaberite publiku',
    'step' => 'Korak :n',
    'audience_student' => 'Za kandidate',
    'audience_school' => 'Za auto-škole',
    'student' => [
        'title' => 'Za kandidate',
        'lead' => 'Imenik auto-škola i demo test su javni. Učenje, probni testovi, simulator i zakazivanje su u portalu kandidata.',
        'steps' => [
            [
                'title' => 'Pronađite auto-školu',
                'text' => 'Imenik prikazuje aktivne auto-škole. Pretražujete po nazivu, gradu i kategoriji, filtrirate po najnižoj objavljenoj ceni i birate redosled, uključujući "Blizu mene". Demo test od nekoliko pitanja možete probati bez prijave.',
                'alt' => 'Imenik auto-škola sa pretragom po nazivu, gradu i kategoriji i filterom po ceni',
            ],
            [
                'title' => 'Učite teoriju u kratkim temama',
                'text' => 'Teorija je podeljena na kratke teme. Označavate pročitano, a uz temu možete rešiti kratak kviz za proveru znanja.',
                'alt' => 'Portal kandidata: učenje po temama',
            ],
            [
                'title' => 'Probni testovi i napredak',
                'text' => 'Probni testovi se pokreću iz portala. Pitanja na kojima pogrešite vraćaju se u razmacima (1, 3, 7, 14 i 30 dana), podsetnik za ponavljanje je opcion i ne sadrži pitanja ni rezultate, a kad ima dovoljno podataka prikazuje se procena spremnosti za teorijski ispit.',
                'alt' => 'Stranica Probni testovi: moj napredak, ponavljanje grešaka, podsetnik i spremnost za teorijski ispit',
            ],
            [
                'title' => 'Simulator vožnje kao vežba',
                'text' => 'Simulator se otvara u portalu uz jednokratni kod. Prikazuje preporuke za vežbu, dodeljene scenarije, vaše sesije i najčešće prekršaje. Simulator je vežba i dopuna stvarnoj vožnji, ne zamena, i ne garantuje prolaz ispita.',
                'alt' => 'Simulator vožnje u portalu: preporuke za vežbu, dodeljeni scenariji i poslednje sesije',
            ],
            [
                'title' => 'Zakažite vožnju ili pošaljite zahtev',
                'text' => 'Ako škola uključi samozakazivanje, termin vožnje birate sami; inače šaljete zahtev školi. Podsetnike možete dobijati preko SMS-a, Vibera ili Telegrama, samo uz vašu saglasnost, i odjaviti se u svakom trenutku.',
                'alt' => 'Zakazivanje termina vožnje u portalu: poruka da škola nije uključila samozakazivanje i kanali za podsetnike',
            ],
        ],
    ],
    'school' => [
        'title' => 'Za auto-školu',
        'lead' => 'Osoblje radi u radnom prostoru Practice OS: kandidati, instruktori, vozila i termini na jednom mestu.',
        'steps' => [
            [
                'title' => 'Evidencija kandidata',
                'text' => 'Kandidati su na jednoj listi, sa dodavanjem i izmenom podataka. Uz nju se vode upisi, instruktori, vozila, rokovi i uslovi za ispit.',
                'alt' => 'Lista kandidata u radnom prostoru škole sa dugmetom Dodaj kandidata',
            ],
            [
                'title' => 'Serije termina vožnje',
                'text' => 'Više nedeljnih termina pravi se u jednom koraku: biraju se kandidat, instruktor, vozilo, dani u nedelji, prvi datum, vreme, trajanje i broj nedelja. Termini koji se sudaraju sa drugim terminima, ispitima ili predavanjima se preskaču i navode u izveštaju.',
                'alt' => 'Obrazac Nova serija: kandidat, instruktor, vozilo, dani u nedelji, vreme, trajanje i broj nedelja',
            ],
        ],
    ],
    'video_heading' => 'Pogledajte za minut',
    'video_title' => 'Video: kako radi :brand',
    'video_soon' => 'Video uskoro',
    'video_soon_text' => 'Video-uputstvo se priprema. Do tada pogledajte korake iznad.',
    'video_play' => 'Pusti video: :title',
    'video_privacy' => 'Video se učitava tek kad kliknete. Do tada se ništa ne šalje servisu YouTube.',
    'video_privacy_wistia' => 'Video se učitava tek kad kliknete. Do tada se ništa ne šalje servisu Wistia.',
    'video_transcript' => 'Transkript videa',
    'video_noscript' => 'Otvori video na servisu YouTube',
    'video_noscript_wistia' => 'Otvori video na servisu Wistia',
    'video_music' => 'Muzika: ":track" (skraćeno) Kevin MacLeod (incompetech.com), CC BY 4.0',
    'cta_title' => 'Spremni da počnete?',
    'cta_lead' => 'Kandidati se prijavljuju u portal, a osoblje škole u radni prostor.',
    'cta_student' => 'Prijava za kandidate',
    'cta_directory' => 'Imenik auto-škola',
    'cta_demo' => 'Probaj demo test',
    'cta_school' => 'Prijava za osoblje',
    'cta_pricing' => 'Cijene',
    'faq_title' => 'Česta pitanja',
    'faq' => [
        [
            'q' => 'Mogu li isprobati bez naloga?',
            'a' => 'Imenik auto-škola i demo test su javni: demo test ima nekoliko pitanja i radi bez prijave, a rezultat i objašnjenja otvaraju se posle besplatne registracije.',
        ],
        [
            'q' => 'Da li simulator zamenjuje vožnju ili garantuje ispit?',
            'a' => 'Ne. Simulator je vežba i dopuna stvarnoj vožnji. Rezultat ne garantuje prolaz ispita, a pravila bodovanja su ilustrativna dok ih škola ne potvrdi.',
        ],
        [
            'q' => 'Kako se prijavljuje auto-škola?',
            'a' => 'Osoblje se prijavljuje u radni prostor Practice OS. Škola se može pojaviti u javnom imeniku, a profil škole može i da se preuzme ili ispravi preko forme na profilu.',
        ],
        [
            'q' => 'Mogu li da izvezem ili obrišem svoje podatke?',
            'a' => 'Da. U portalu kandidata postoji stranica Privatnost za izvoz i brisanje podataka, a zahtev možete poslati i bez prijave preko javne forme.',
        ],
        [
            'q' => 'Na kojim jezicima je sajt?',
            'a' => 'Na srpskom, bosanskom, hrvatskom, slovenačkom, makedonskom i engleskom. Jezik menjate u zaglavlju stranice.',
        ],
    ],
    'languages' => 'Jezici',
];
