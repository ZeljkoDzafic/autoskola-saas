<?php

// SaaS planovi, probni period i ogranicenja (T-26). Jedini izvor istine za LIMITE i FUNKCIJE po planu. Cijene nisu ovdje
// (odluka vlasnika). Pragovi ispod su PREPORUKA za pregled vlasnika, ne konacna odluka; `null` kod limita znaci "bez ogranicenja".
//
// FAIL-CLOSED: nepoznat plan, istekao probni period, otkazana pretplata, prekoracena odgoda i skola bez pretplate dobijaju
// `free` ogranicenja (App\Domain\Billing\Plans\EntitlementService). Automatska naplata pretplate nije implementirana: dok
// `self_serve_billing` nije ukljucen (i dok ne postoji ugovor s provajderom), plan mijenja iskljucivo platformski admin.
return [
    'signup_plan' => 'start',
    'trial_days' => 30,

    // Skola bez konfigurisane pretplate je na ovom planu. phpunit.xml ga podize da testovi ne zavise od pretplate.
    'unsubscribed_plan' => env('PLANS_UNSUBSCRIBED_PLAN', 'free'),

    // Dani nakon isteka placenog perioda (past_due / istekao period) u kojima plan ostaje aktivan.
    'past_due_grace_days' => 7,

    'billing_timezone' => 'Europe/Sarajevo',

    // Samostalna kupovina plana od strane skole (naplata pretplate). Iskljuceno: nema provajdera ni ugovora.
    'self_serve_billing' => (bool) env('PLANS_SELF_SERVE_BILLING', false),

    'plans' => [
        'free' => [
            'rank' => 0,
            'limits' => ['students' => 15, 'instructors' => 1, 'vehicles' => 1, 'lessons_per_month' => 60, 'messages_per_month' => 0],
            'channels' => ['email'],
            'features' => [],
        ],
        'start' => [
            'rank' => 1,
            'limits' => ['students' => 60, 'instructors' => 3, 'vehicles' => 3, 'lessons_per_month' => 400, 'messages_per_month' => 200],
            'channels' => ['email', 'telegram', 'viber'],
            'features' => ['self_booking', 'parent_access'],
        ],
        'pro' => [
            'rank' => 2,
            'limits' => ['students' => 250, 'instructors' => 10, 'vehicles' => 10, 'lessons_per_month' => 2000, 'messages_per_month' => 1000],
            'channels' => ['email', 'telegram', 'viber', 'sms'],
            'features' => ['self_booking', 'parent_access', 'online_payments', 'api_access'],
        ],
        'business' => [
            'rank' => 3,
            'limits' => ['students' => null, 'instructors' => null, 'vehicles' => null, 'lessons_per_month' => null, 'messages_per_month' => null],
            'channels' => ['email', 'telegram', 'viber', 'sms'],
            'features' => ['self_booking', 'parent_access', 'online_payments', 'api_access'],
        ],
    ],
];
