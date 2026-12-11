<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    // Svi diskovi su privatni: javne slike (galerija skole) servira aplikacijska ruta, nikad direktan URL do diska.
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],
    ],

    'links' => [],
];
