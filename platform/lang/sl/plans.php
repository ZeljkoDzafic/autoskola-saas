<?php

return [
    'title' => 'Načrt in poraba',
    'effective' => 'Veljavni načrt: :plan',
    'degraded' => 'Načrt :plan se ne uporablja (:status), veljajo omejitve načrta Free.',
    'state' => [
        'none' => 'brez naročnine',
        'unknown_plan' => 'neznan načrt',
        'trial_expired' => 'preizkusno obdobje je poteklo',
        'lapsed' => 'plačano obdobje je poteklo',
        'cancelled' => 'naročnina je preklicana',
    ],
    'resource' => 'Vir',
    'used' => 'Porabljeno',
    'max' => 'Omejitev',
    'unlimited' => 'brez omejitve',
    'reached' => 'omejitev dosežena',
    'near' => 'blizu omejitve',
    'features_title' => 'Funkcije v načrtu',
    'self_serve' => 'Načrt lahko spremenite tukaj.',
    'manual_change' => 'Načrt spreminja administrator platforme; samostojno plačevanje naročnine še ni vklopljeno.',
    'exceeded' => 'Načrt :plan dovoljuje največ :max za: :limit. Obrnite se na administratorja za višji načrt.',
    'not_in_plan' => 'Funkcija :feature ni vključena v načrt :plan.',
    'limits' => [
        'students' => 'aktivni kandidati',
        'instructors' => 'aktivni inštruktorji',
        'vehicles' => 'aktivna vozila',
        'lessons_per_month' => 'termini vožnje na mesec',
        'messages_per_month' => 'sporočila (SMS, Viber, Telegram) na mesec',
    ],
    'features' => [
        'self_booking' => 'samorezervacija',
        'parent_access' => 'dostop za starše',
        'online_payments' => 'spletno plačilo',
        'api_access' => 'dostop do API',
    ],
];
