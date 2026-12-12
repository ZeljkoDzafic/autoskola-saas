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
    ],
];
