<?php

// Integracija simulatora vozaca (spec 002-simulator-integration). Pravila bodovanja su ILUSTRATIVNA dok ih skola/strucnjak ne potvrdi;
// ne tvrdi se da simulator zamjenjuje obavezne casove ni da rezultat garantuje prolaz ispita.
return [
    // URL web simulatora u portalu polaznika: lokalni build u public/simulator ili vanjski HTTPS izvor. CSP stranice dopusta samo taj izvor.
    'web_url' => env('SIMULATOR_WEB_URL', '/simulator/index.html'),

    // Gdje `simulator:publish-build` upisuje buildove (<verzija>/ i pokazivac `current`). Zadano public/simulator.
    'builds_path' => env('SIMULATOR_BUILDS_PATH'),

    // Adresa API-ja simulatora koju portal predaje web klijentu (zadano: APP_URL + /simulator/v1). Klijent trazi https (ili localhost).
    'api_url' => env('SIMULATOR_API_URL'),

    // Protokol/URL pokretaca kokpit stanice (instruktorska konzola prikazuje poveznicu i kod; stanica ga razmjenjuje za token).
    'cockpit_launch_url' => env('SIMULATOR_COCKPIT_LAUNCH_URL', 'vozacka-cockpit://start'),

    // Jednokratni kod za SSO (portal polaznika / konzola instruktora) i kratkotrajan token simulatora (samo ability `simulator`).
    'launch_code_ttl_seconds' => 300,
    'token_ttl_minutes' => 120,

    // Granice ulaza: klijentu se ne vjeruje. Tijelo zahtjeva je ograniceno i na nivou rute.
    'limits' => [
        'max_violations' => 200,
        'max_duration_s' => 7200,
        'max_body_bytes' => 65536,
        'max_batch' => 50,
        'max_future_skew_minutes' => 10,
        'max_age_days' => 90,
    ],

    // Dozvoljeni kljucevi metapodataka snimka (bez videa; samo opis i referenca).
    'replay_meta_keys' => ['format', 'frames', 'size_bytes', 'storage_ref', 'camera', 'duration_s'],

    // Pocetni katalog scenarija i pravila: kopija shared/scenarios i shared/rulesets iz repoa simulatora (komanda simulator:catalog-import upisuje i manifest sa izvorom i
    // kontrolnim zbirovima). Skola dobija kopiju pri prvoj upotrebi; starija izdanja ostaju prihvatljiva za sesije starih klijenata (simulator_scenario_versions).
    'catalog_path' => env('SIMULATOR_CATALOG_PATH', base_path('database/simulator-catalog')),

    // Grupe prekrsaja za preporuke ("vjezbaj raskrsnice"): tip prekrsaja -> tema.
    'violation_topics' => [
        'intersections' => ['stop_not_made', 'stop_yield', 'red_light', 'yellow_avoidable', 'priority_not_given', 'priority_right', 'yield_not_given', 'yield_sign', 'roundabout_yield', 'left_turn_yield'],
        'speed' => ['speeding'],
        'lane' => ['off_road', 'wrong_lane', 'no_indicator', 'unsafe_overtake'],
        'parking' => ['illegal_parking', 'parking_touch', 'parking_corrections', 'cone_hit'],
        'basics' => ['stop_box_missed', 'handbrake_driving', 'engine_stall'],
        'safety' => ['pedestrian_yield', 'pedestrian_hit', 'collision'],
    ],
    // Tip prekrsaja -> slug teme u modulu za ucenje (pocetni paket). Pravilo skupa pravila moze imati vlastiti `lesson` slug koji ima prednost
    // (violation_rules.<tip>.lesson); veza se pokazuje samo ako tema sa tim slugom postoji i objavljena je za polaznika.
    'violation_lessons' => [
        'stop_not_made' => 'raskrsnice-kruzni-tok-semafor',
        'red_light' => 'raskrsnice-kruzni-tok-semafor',
        'priority_not_given' => 'prvenstvo-prolaza',
        'yield_not_given' => 'prvenstvo-prolaza',
        'speeding' => 'brzina-zaustavni-put',
    ],
    // Preporuka se daje tek kad je u zadnjih `window` sesija bar `min_count` prekrsaja teme.
    'recommendation' => ['window' => 10, 'min_count' => 3],

    // Vjestine za ocjenjivanje voznje u stvarnom autu (1-5) i teme voznje; kodovi se prevode u lang/*/simulator.php.
    'skills' => ['vehicle_control', 'observation', 'speed_adaptation', 'intersections', 'priority', 'parking', 'lane_keeping', 'communication'],
    'driving_topics' => ['city', 'intersections', 'roundabout', 'parking', 'hill_start', 'highway', 'night', 'maneuvers'],
];
