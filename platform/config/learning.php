<?php

return [
    // Prag kviza teme (procenat tacnih odgovora) i broj pitanja u kvizu. Polazne vrijednosti; skola/vlasnik ih kalibrise.
    'quiz_pass_percent' => (int) env('LEARNING_QUIZ_PASS_PERCENT', 80),
    'quiz_questions' => (int) env('LEARNING_QUIZ_QUESTIONS', 5),
    'quiz_min_questions' => 3,

    // Preporuke "ponovi temu": oblast je slaba ispod praga tacnosti uz najmanje toliko odgovora (isti princip kao spremnost za ispit).
    'recommend' => [
        'weak_percent' => 70,
        'min_answers' => 5,
        'limit' => 5,
    ],

    // Odobravanje: ako je ukljuceno, autor teme ne moze sam odobriti vlastiti sadrzaj (preporuceno za platformski paket i vece skole).
    'require_separate_reviewer' => (bool) env('LEARNING_REQUIRE_SEPARATE_REVIEWER', false),

    // Veza teme sa scenarijem u web simulatoru voznje: placeholder iza zastavice dok simulator ne objavi javni ugovor (scenarij se samo imenuje).
    'simulator_links' => (bool) env('LEARNING_SIMULATOR_LINKS', false),
    'simulator_url' => env('LEARNING_SIMULATOR_URL'),

    // Pocetni paket platforme (database/seeders/data/learning): ucitava se kao nacrt "ceka strucni pregled"; nikad se ne objavljuje automatski.
    'starter_pack_path' => database_path('seeders/data/learning'),
];
