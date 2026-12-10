<?php

return [
    'not_official' => 'Navedite vir in licenco. Vozačka ne trdi, da so vprašanja uradna.',
    'source' => [
        'unspecified' => 'Vir ni naveden',
        'label' => 'Vir: :name',
        'license' => 'Licenca: :name',
        'version' => 'različica :name',
    ],
    'fields' => [
        'source_type' => 'Vrsta vira',
        'source_name' => 'Naziv vira',
        'license_name' => 'Licenca',
        'source_version' => 'Različica',
        'source_url' => 'Povezava do vira',
        'source_checked_on' => 'Vir preverjen',
    ],
    'types' => [
        'school_own' => 'Vprašanja šole',
        'licensed' => 'Licencirana',
        'open_license' => 'Odprta licenca',
    ],
    'import' => [
        'action' => 'Uvoz CSV',
        'help' => 'CSV glava: area,question_text,explanation,option_a,option_b,option_c,option_d,correct. Vse ali nič. Banka mora imeti naveden vir.',
        'file' => 'Datoteka CSV',
        'done' => 'Uvoženih vprašanj: :count',
        'failed' => 'Uvoz ni izveden, nič ni zapisano',
        'line' => 'Vrstica :line',
        'errors' => [
            'source_missing' => 'Banka nima navedenega vira',
            'too_large' => 'Datoteka je prevelika',
            'unreadable' => 'Datoteke ni mogoče prebrati',
            'header' => 'Napačna glava',
            'empty' => 'Prazna datoteka',
            'too_many_rows' => 'Preveč vrstic (največ 2000)',
            'area' => 'Področje je obvezno',
            'question_text' => 'Besedilo vprašanja je obvezno',
            'options_min' => 'Potrebna sta vsaj dva odgovora',
            'options_gap' => 'Odgovor D brez odgovora C',
            'option_length' => 'Odgovor je predolg',
            'explanation' => 'Pojasnilo je predolgo',
            'correct' => 'Pravilni odgovor mora biti a-d',
            'correct_empty' => 'Pravilni odgovor je prazen',
        ],
    ],
];
