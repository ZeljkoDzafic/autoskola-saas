<?php

return [
    'subject' => 'Podsjetnik iz auto-škole',
    'templates' => [
        'lesson' => 'Podsjetnik iz :school: termin vožnje je :time.',
        'exam_theory' => 'Podsjetnik iz :school: teorijski ispit je :time.',
        'exam_practical' => 'Podsjetnik iz :school: praktični ispit je :time.',
        'theory' => 'Podsjetnik iz :school: predavanje ":title" je :time.',
        'waitlist_slot' => 'Novost iz :school: oslobodio se termin vožnje (:time). Zakaži ga u portalu.',
    ],
    'prefs' => [
        'title' => 'Kanali za podsjetnike',
        'hint' => 'SMS, Viber i Telegram podsjetnici se šalju samo uz tvoju saglasnost. Možeš se odjaviti u svakom trenutku.',
        'address' => 'Broj ili ID',
        'opt_in' => 'Prijavi me',
        'opt_out' => 'Odjavi me',
        'active' => 'Aktivno',
        'inactive' => 'Nije aktivno',
        'saved' => 'Postavka je sačuvana.',
    ],
    'channels' => [
        'sms' => 'SMS',
        'viber' => 'Viber',
        'telegram' => 'Telegram',
        'email' => 'E-pošta',
    ],
];
