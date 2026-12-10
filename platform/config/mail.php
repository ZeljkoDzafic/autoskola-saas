<?php

return [
    'default' => env('MAIL_MAILER', 'log'),
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'encryption' => env('MAIL_ENCRYPTION'),
        ],
        'log' => ['transport' => 'log', 'channel' => env('MAIL_LOG_CHANNEL')],
        'array' => ['transport' => 'array'],
    ],
    // Potpis pošiljaoca: ime proizvoda je "Vozačka", ne ime repozitorija.
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'noreply@vozacka.net'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Vozačka')),
    ],
];
