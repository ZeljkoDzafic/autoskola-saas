<?php

// Samo ono što se razlikuje od zadanih vrijednosti frameworka (mailer, transport i sl. dolaze iz njega).
return [
    // Potpis pošiljaoca: ime proizvoda je "Vozačka", ne ime repozitorija.
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'noreply@vozacka.net'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Vozačka')),
    ],
];
