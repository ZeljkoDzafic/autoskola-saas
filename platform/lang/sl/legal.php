<?php

// STROJNI PRIJEVOD (slovenski, strojni prevod): prevedeni su samo naslovi, navigacija, baner i tekst pristanka pri registraciji.
// Ostatak (tijela dokumenata, tabele, oznake) pada na srpski original dok se ne prevede nakon pravnog pregleda [ČEKA PRAVNI PREGLED].

return array_replace_recursive(require lang_path('sr/legal.php'), [
    'banner_title' => 'Osnutek dokumenta, pravno ni pregledan',
    'banner_text' => 'To besedilo je delovna različica in se ne sme šteti za dokončen pravni dokument. Deli, označeni z :pending, čakajo odvetnika.',
    'nav_label' => 'Pravne informacije',
    'nav' => [
        'terms' => 'Pogoji uporabe',
        'privacy' => 'Politika zasebnosti',
        'cookies' => 'Politika piškotkov',
        'dpa' => 'Obdelava podatkov',
        'imprint' => 'Pravne informacije',
        'request' => 'Zahteva za podatke',
    ],
    'footer_label' => 'Pravno',
    'version_line' => 'Različica dokumenta: :version (osnutek). Posodobljeno: :date.',
    'register_accept' => 'Sprejemam :terms in potrjujem, da sem prebral/a :privacy.',
    'register_accept_terms' => 'pogoje uporabe',
    'register_accept_privacy' => 'politiko zasebnosti',
    'register_required' => 'Za nadaljevanje morate sprejeti pogoje uporabe in politiko zasebnosti.',
    'register_version' => 'Različica dokumentov: :version.',
    'admin_warning' => 'Pravna besedila so osnutek in niso pravno pregledana (LEGAL_REVIEWED=false). Ne objavljajte javno, dokler odvetnik ne odobri besedil.',
    'pages' => [
        'terms' => [
            'title' => 'Pogoji uporabe',
        ],
        'privacy' => [
            'title' => 'Politika zasebnosti',
        ],
        'cookies' => [
            'title' => 'Politika piškotkov',
        ],
        'dpa' => [
            'title' => 'Obdelava podatkov (obdelovalec)',
        ],
        'imprint' => [
            'title' => 'Pravne informacije',
        ],
        'request' => [
            'title' => 'Zahteva za podatke',
        ],
    ],
]);
