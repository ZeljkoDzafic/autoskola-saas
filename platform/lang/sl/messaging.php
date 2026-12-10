<?php

return [
    'subject' => 'Opomnik iz avtošole',
    'templates' => [
        'lesson' => 'Opomnik iz :school: termin vožnje je :time.',
        'exam_theory' => 'Opomnik iz :school: teoretični izpit je :time.',
        'exam_practical' => 'Opomnik iz :school: praktični izpit je :time.',
        'theory' => 'Opomnik iz :school: predavanje ":title" je :time.',
        'waitlist_slot' => 'Novica iz :school: sprostil se je termin vožnje (:time). Rezerviraj ga v portalu.',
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
    ],
    'channels' => [
        'sms' => 'SMS',
        'viber' => 'Viber',
        'telegram' => 'Telegram',
        'email' => 'E-pošta',
    ],
];
