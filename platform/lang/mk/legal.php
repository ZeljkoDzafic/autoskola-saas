<?php

// STROJNI PRIJEVOD (makedonski, strojen prevod): prevedeni su samo naslovi, navigacija, baner i tekst pristanka pri registraciji.
// Ostatak (tijela dokumenata, tabele, oznake) pada na srpski original dok se ne prevede nakon pravnog pregleda [ČEKA PRAVNI PREGLED].

return array_replace_recursive(require lang_path('sr/legal.php'), [
    'banner_title' => 'Нацрт на документ, не е правно прегледан',
    'banner_text' => 'Овој текст е работна верзија и не смее да се смета за конечен правен документ. Деловите означени со :pending чекаат адвокат.',
    'nav_label' => 'Правни информации',
    'nav' => [
        'terms' => 'Услови за користење',
        'privacy' => 'Политика за приватност',
        'cookies' => 'Политика за колачиња',
        'dpa' => 'Обработка на податоци',
        'imprint' => 'Правни информации',
        'request' => 'Барање за податоци',
    ],
    'footer_label' => 'Правно',
    'version_line' => 'Верзија на документот: :version (нацрт). Ажурирано: :date.',
    'register_accept' => 'Ги прифаќам :terms и потврдувам дека ја прочитав :privacy.',
    'register_accept_terms' => 'условите за користење',
    'register_accept_privacy' => 'политиката за приватност',
    'register_required' => 'За да продолжите мора да ги прифатите условите за користење и политиката за приватност.',
    'register_version' => 'Верзија на документите: :version.',
    'admin_warning' => 'Правните текстови се нацрт и не се правно прегледани (LEGAL_REVIEWED=false). Не објавувајте јавно додека адвокат не ги одобри текстовите.',
    'pages' => [
        'terms' => [
            'title' => 'Услови за користење',
        ],
        'privacy' => [
            'title' => 'Политика за приватност',
        ],
        'cookies' => [
            'title' => 'Политика за колачиња',
        ],
        'dpa' => [
            'title' => 'Обработка на податоци (обработувач)',
        ],
        'imprint' => [
            'title' => 'Правни информации',
        ],
        'request' => [
            'title' => 'Барање за податоци',
        ],
    ],
]);
