<?php

return [
    'subject' => 'Podsjetnik iz autoškole',
    'templates' => [
        'lesson' => 'Podsjetnik iz :school: termin vožnje je :time.',
        'exam_theory' => 'Podsjetnik iz :school: teorijski ispit je :time.',
        'exam_practical' => 'Podsjetnik iz :school: praktični ispit je :time.',
        'theory' => 'Podsjetnik iz :school: predavanje ":title" je :time.',
        'waitlist_slot' => 'Novost iz :school: oslobodio se termin vožnje (:time). Zakaži ga u portalu.',
        'deadline_due' => 'Podsjetnik iz :school: približava se rok u tvom upisu (:date). Detalje pogledaj u portalu: :url',
        'review_due' => 'Podsjetnik iz :school: danas imaš pitanja za ponavljanje. Otvori portal: :url',
        'installment_due' => 'Podsjetnik iz :school: približava se rok plaćanja (:date). Pregled računa: :url',
        'installment_overdue' => 'Obavijest iz :school: rok plaćanja (:date) je prošao. Pregled računa: :url',
    ],
    'prefs' => [
        'title' => 'Kanali za podsjetnike',
        'hint' => 'SMS, Viber i Telegram podsjetnici šalju se samo uz tvoj pristanak. Možeš se odjaviti u svakom trenutku.',
        'address' => 'Broj ili ID',
        'opt_in' => 'Prijavi me',
        'opt_out' => 'Odjavi me',
        'active' => 'Aktivno',
        'inactive' => 'Nije aktivno',
        'saved' => 'Postavka je sačuvana.',
        'link' => 'Poveži preko bota',
        'link_ready' => 'Poveznica za :channel je spremna (vrijedi 15 minuta):',
        'link_open' => 'Otvori',
        'link_unavailable' => 'Povezivanje preko bota trenutno nije dostupno.',
    ],
    'bot' => [
        'linked' => 'Povezano. Podsjetnici će stizati ovdje. Pošaljite /stop za odjavu.',
        'invalid' => 'Kod nije važeći ili je istekao. Zatražite novu poveznicu u portalu.',
        'stopped' => 'Odjavljeni ste. Više nećete primati poruke.',
        'how_to' => 'Za povezivanje otvorite poveznicu iz portala škole.',
    ],
    'channels' => [
        'sms' => 'SMS',
        'viber' => 'Viber',
        'telegram' => 'Telegram',
        'email' => 'E-pošta',
    ],
];
