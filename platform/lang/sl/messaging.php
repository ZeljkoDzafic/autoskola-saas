<?php

return [
    'subject' => 'Opomnik iz avtošole',
    'templates' => [
        'lesson' => 'Opomnik iz :school: termin vožnje je :time.',
        'exam_theory' => 'Opomnik iz :school: teoretični izpit je :time.',
        'exam_practical' => 'Opomnik iz :school: praktični izpit je :time.',
        'theory' => 'Opomnik iz :school: predavanje ":title" je :time.',
        'waitlist_slot' => 'Novica iz :school: sprostil se je termin vožnje (:time). Rezerviraj ga v portalu.',
        'deadline_due' => 'Opomnik iz :school: bliža se rok v tvojem vpisu (:date). Podrobnosti poglej v portalu: :url',
        'review_due' => 'Opomnik iz :school: danes imaš vprašanja za ponavljanje. Odpri portal: :url',
        'installment_due' => 'Opomnik iz :school: bliža se rok plačila (:date). Pregled računov: :url',
        'installment_overdue' => 'Obvestilo iz :school: rok plačila (:date) je potekel. Pregled računov: :url',
    ],
    'prefs' => [
        'title' => 'Kanali za opomnike',
        'hint' => 'SMS, Viber in Telegram opomniki se pošiljajo samo z vašim soglasjem.',
        'address' => 'Številka ali ID',
        'opt_in' => 'Prijavi',
        'opt_out' => 'Odjavi',
        'active' => 'Aktivno',
        'inactive' => 'Ni aktivno',
        'saved' => 'Nastavitev shranjena.',
        'link' => 'Poveži prek bota',
        'link_ready' => 'Povezava za :channel je pripravljena (velja 15 minut):',
        'link_open' => 'Odpri',
        'link_unavailable' => 'Povezovanje prek bota trenutno ni na voljo.',
    ],
    'bot' => [
        'linked' => 'Povezano. Opomniki bodo prihajali sem. Pošljite /stop za odjavo.',
        'invalid' => 'Koda ni veljavna ali je potekla. V portalu zahtevajte novo povezavo.',
        'stopped' => 'Odjavljeni ste. Sporočil ne boste več prejemali.',
        'how_to' => 'Za povezavo odprite povezavo iz portala šole.',
    ],
    'channels' => [
        'sms' => 'SMS',
        'viber' => 'Viber',
        'telegram' => 'Telegram',
        'email' => 'E-pošta',
    ],
];
