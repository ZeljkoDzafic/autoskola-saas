<?php

return [
    'lesson_reminders' => env('LESSON_REMINDERS_ENABLED', false),
    'vehicle_alerts' => env('VEHICLE_ALERTS_ENABLED', false),
    // Vlastite slike pitanja (SVG/PNG) koje javne stranice testa serviraju kao staticke fajlove
    'question_images_path' => public_path('img/questions'),
];
