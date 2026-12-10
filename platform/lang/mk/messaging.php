<?php

return [
    'subject' => 'Потсетник од автошколата',
    'templates' => [
        'lesson' => 'Потсетник од :school: терминот за возење е :time.',
        'exam_theory' => 'Потсетник од :school: теоретскиот испит е :time.',
        'exam_practical' => 'Потсетник од :school: практичниот испит е :time.',
        'theory' => 'Потсетник од :school: предавањето ":title" е :time.',
        'waitlist_slot' => 'Од :school: се ослободи термин (:time). Закажи го во порталот.',
    ],
    'prefs' => [
        'title' => 'Канали за потсетници',
        'hint' => 'SMS, Viber и Telegram потсетници се испраќаат само со твоја согласност.',
        'address' => 'Број или ID',
        'opt_in' => 'Пријави ме',
        'opt_out' => 'Одјави ме',
        'active' => 'Активно',
        'inactive' => 'Не е активно',
        'saved' => 'Поставката е зачувана.',
    ],
    'channels' => [
        'sms' => 'SMS',
        'viber' => 'Viber',
        'telegram' => 'Telegram',
        'email' => 'Е-пошта',
    ],
];
