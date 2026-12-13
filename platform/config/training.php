<?php

return [
    'lesson_reminders' => env('LESSON_REMINDERS_ENABLED', false),
    'vehicle_alerts' => env('VEHICLE_ALERTS_ENABLED', false),
    // Vlastite slike pitanja (SVG/PNG) koje javne stranice testa serviraju kao staticke fajlove
    'question_images_path' => public_path('img/questions'),

    // Razmaknuto ponavljanje (Leitner kutije): kutija N ima razmak intervals[N-1] dana. Tacan odgovor vodi u sljedecu kutiju,
    // pogresan vraca u kutiju 1 sa rokom za wrong_due_days. Pitanje je "savladano" od kutije mastered_box naviše.
    'review' => [
        'intervals' => [1, 3, 7, 14, 30],
        'wrong_due_days' => 1,
        'mastered_box' => 4,
        'due_max_questions' => 20,
    ],

    // Indikator spremnosti za teorijski ispit: transparentna heuristika, nije garancija prolaza. Pragovi su polazne vrijednosti
    // koje skola/vlasnik treba kalibrisati prema stvarnoj prolaznosti (PassRateReport).
    'readiness' => [
        'attempts_considered' => 5,     // koliko zadnjih ispitnih pokusaja ulazi u prosjek
        'min_attempts' => 3,            // manje od toga: "nema dovoljno podataka"
        'margin_points' => 5,           // prosjek mora biti najmanje prag banke + margina (procentni poeni)
        'min_area_percent' => 70,       // nijedna oblast ne smije biti ispod ovoga
        'min_area_answers' => 5,        // oblast se ocjenjuje tek sa toliko odgovora
        'min_coverage_percent' => 80,   // udio objavljenih pitanja banke koja je polaznik vidio
        'almost_max_unmet' => 1,        // "skoro": najvise toliko neispunjenih uslova
    ],

    // Skolski dashboard: pragovi koji sprjecavaju zakljucke iz premalo podataka.
    'dashboard' => [
        'period_days' => 90,
        'min_area_answers' => 20,
        'min_question_answers' => 10,
        'inactive_days' => 14,
        'exam_horizon_days' => 30,
        'trend_drop_points' => 10,
        'occupancy_days' => 14,
        'list_limit' => 10,
        // Obavijest instruktoru o njegovim polaznicima u riziku: isti polaznik najvise jednom u ovolikom broju dana.
        'instructor_notice_days' => 14,
        'instructor_emails' => (bool) env('INSTRUCTOR_RISK_ALERTS_ENABLED', false),
        // Polaznik je "njegov" ako je sa instruktorom imao termin voznje unazad ovoliko dana ili ga ima unaprijed.
        'instructor_link_days' => 60,
    ],

    // Rang lista pod pseudonimom (opt-in). Maloljetnici ne ucestvuju dok vlasnik/pravnik ne odluci drugacije (Z4).
    'leaderboard' => [
        'allow_minors' => (bool) env('LEADERBOARD_ALLOW_MINORS', false),
        // Lista se prikazuje tek kad ima bar toliko ucesnika (pseudonim je prepoznatljiv u maloj grupi).
        'min_participants' => 10,
        'top' => 10,
        // Dnevni plafon tacnih odgovora koji se broje (da se ne nagradjuje samo kolicina).
        'daily_cap' => 100,
    ],

    // Vjestine voznje koje instruktor ocjenjuje po terminu (0 nije poceo, 1 uci, 2 samostalno). Fiksna lista; kategorije bez vlastite
    // liste koriste 'default'. Interna evidencija skole, ne sluzbeni sadrzaj ispita. Prevodi: wave4.skills.*
    'skills' => [
        'B' => ['parking_parallel', 'parking_perpendicular', 'reversing', 'hill_start', 'lane_change', 'intersections', 'roundabout', 'city_traffic'],
        'default' => ['starting_stopping', 'steering', 'lane_change', 'intersections', 'roundabout', 'city_traffic', 'reversing', 'road_traffic'],
    ],

    // Znacke za savladane oblasti testa (licno, bez poredjenja): bar toliko odgovora i bar ovoliki procenat tacnih.
    'badges' => ['min_answers' => 20, 'min_percent' => 85],
];
