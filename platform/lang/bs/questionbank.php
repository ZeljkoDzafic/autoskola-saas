<?php

return [
    'not_official' => 'Navedite izvor i licencu. Vozačka ne tvrdi da su pitanja službena.',
    'source' => [
        'unspecified' => 'Izvor nije naveden',
        'label' => 'Izvor: :name',
        'license' => 'Licenca: :name',
        'version' => 'verzija :name',
    ],
    'fields' => [
        'source_type' => 'Vrsta izvora',
        'source_name' => 'Naziv izvora',
        'license_name' => 'Licenca',
        'source_version' => 'Verzija',
        'source_url' => 'Veza prema izvoru',
        'source_checked_on' => 'Izvor provjeren',
    ],
    'types' => [
        'school_own' => 'Pitanja škole',
        'licensed' => 'Licencirana',
        'open_license' => 'Otvorena licenca',
    ],
    'import' => [
        'action' => 'Uvoz CSV',
        'help' => 'CSV zaglavlje: area,question_text,explanation,option_a,option_b,option_c,option_d,correct. Sve ili ništa. Banka mora imati naveden izvor.',
        'file' => 'CSV datoteka',
        'done' => 'Uvezeno pitanja: :count',
        'failed' => 'Uvoz nije izvršen, ništa nije upisano',
        'line' => 'Red :line',
        'errors' => [
            'source_missing' => 'Banka nema naveden izvor',
            'too_large' => 'Datoteka je prevelika',
            'unreadable' => 'Datoteka nije čitljiva',
            'header' => 'Neispravno zaglavlje',
            'empty' => 'Prazna datoteka',
            'too_many_rows' => 'Previše redova (najviše 2000)',
            'area' => 'Oblast je obavezna',
            'question_text' => 'Tekst pitanja je obavezan',
            'options_min' => 'Potrebne su najmanje dvije opcije',
            'options_gap' => 'Opcija D bez opcije C',
            'option_length' => 'Opcija je predugačka',
            'explanation' => 'Objašnjenje je predugo',
            'correct' => 'Tačan odgovor mora biti a-d',
            'correct_empty' => 'Tačna opcija je prazna',
        ],
    ],
];
