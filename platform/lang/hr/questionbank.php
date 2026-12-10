<?php

return [
    'not_official' => 'Navedite izvor i licenciju. Vozačka ne tvrdi da su pitanja službena.',
    'source' => [
        'unspecified' => 'Izvor nije naveden',
        'label' => 'Izvor: :name',
        'license' => 'Licencija: :name',
        'version' => 'verzija :name',
    ],
    'fields' => [
        'source_type' => 'Vrsta izvora',
        'source_name' => 'Naziv izvora',
        'license_name' => 'Licencija',
        'source_version' => 'Verzija',
        'source_url' => 'Poveznica na izvor',
        'source_checked_on' => 'Izvor provjeren',
    ],
    'types' => [
        'school_own' => 'Pitanja škole',
        'licensed' => 'Licencirana',
        'open_license' => 'Otvorena licencija',
    ],
    'import' => [
        'action' => 'Uvoz CSV',
        'help' => 'CSV zaglavlje: area,question_text,explanation,option_a,option_b,option_c,option_d,correct. Sve ili ništa. Banka mora imati naveden izvor.',
        'file' => 'CSV datoteka',
        'done' => 'Uvezeno pitanja: :count',
        'failed' => 'Uvoz nije izvršen, ništa nije upisano',
        'line' => 'Redak :line',
        'errors' => [
            'source_missing' => 'Banka nema naveden izvor',
            'too_large' => 'Datoteka je prevelika',
            'unreadable' => 'Datoteka nije čitljiva',
            'header' => 'Neispravno zaglavlje',
            'empty' => 'Prazna datoteka',
            'too_many_rows' => 'Previše redaka (najviše 2000)',
            'area' => 'Područje je obavezno',
            'question_text' => 'Tekst pitanja je obavezan',
            'options_min' => 'Potrebne su barem dvije opcije',
            'options_gap' => 'Opcija D bez opcije C',
            'option_length' => 'Opcija je predugačka',
            'explanation' => 'Objašnjenje je predugo',
            'correct' => 'Točan odgovor mora biti a-d',
            'correct_empty' => 'Točna opcija je prazna',
        ],
    ],
];
