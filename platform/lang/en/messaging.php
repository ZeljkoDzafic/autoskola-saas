<?php

return [
    'subject' => 'Reminder from your driving school',
    'templates' => [
        'lesson' => 'Reminder from :school: your driving lesson is at :time.',
        'exam_theory' => 'Reminder from :school: your theory exam is at :time.',
        'exam_practical' => 'Reminder from :school: your practical exam is at :time.',
        'theory' => 'Reminder from :school: theory class ":title" is at :time.',
        'waitlist_slot' => 'News from :school: a driving slot was freed (:time). Book it in the portal.',
    ],
    'prefs' => [
        'title' => 'Reminder channels',
        'hint' => 'SMS, Viber and Telegram reminders are sent only if you opt in. You can opt out at any time.',
        'address' => 'Number or ID',
        'opt_in' => 'Opt in',
        'opt_out' => 'Opt out',
        'active' => 'Active',
        'inactive' => 'Not active',
        'saved' => 'Preference saved.',
    ],
    'channels' => [
        'sms' => 'SMS',
        'viber' => 'Viber',
        'telegram' => 'Telegram',
        'email' => 'E-mail',
    ],
];
