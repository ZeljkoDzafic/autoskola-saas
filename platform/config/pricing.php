<?php

/*
 * Javni cjenovnik (/cijene). JEDINI izvor cijena za javnu stranicu, komponentu <x-pricing.plans> i platform widget.
 *
 * STANJE (2026-12-14): iznosi su PREPORUKA iz CIJENE-TRZISTE-2026-12.md koju je vlasnik potvrdio instrukcijom
 * "stavi cijenu"; nisu konačna poslovna odluka i mogu se mijenjati. Iznos null ostaje "Cijena na upit". Cijene se
 * mijenjaju SAMO ovdje (po valuti), npr. 'price' => ['BAM' => 49, 'EUR' => 25]. EUR je zaokruženi ekvivalent
 * (1 EUR = 1,95583 KM).
 *
 * Limiti, kanali i funkcije se NE ponavljaju ovdje: čitaju se iz config/plans.php preko `plan_code`. Plan `free` nije na
 * javnoj stranici: to je fail-closed plan škole bez pretplate, ne ponuda.
 *
 * Šema plana:
 *   plan_code      kôd iz config/plans.php (odatle limiti, kanali i funkcije)
 *   price          [valuta => iznos|null]; null = "Cijena na upit"
 *   extra_location [valuta => iznos|null] ili null ako se dodatna lokacija ne naplaćuje
 *   trial_days     broj dana, null, ili 'plans' = uzmi config('plans.trial_days') (samo za plan koji je `plans.signup_plan`)
 *   proposed       true = iznos je samo PRIJEDLOG i javno se prikazuje tek uz PRICING_PUBLISH_PROPOSED=true
 */
return [
    'currencies' => [
        'BAM' => ['label' => 'KM'],
        'EUR' => ['label' => '€'],
    ],
    // Zadana valuta po jeziku stranice (isti obrazac kao dental i termini).
    'default_currency' => [
        'bs' => 'BAM', 'sr' => 'BAM', 'hr' => 'EUR', 'sl' => 'EUR', 'mk' => 'EUR', 'en' => 'EUR',
    ],
    'period' => 'month',
    // Kôd preporučenog plana ili null (bez oznake). Ostaje null dok vlasnik ne izabere.
    'recommended' => null,
    // Zastavica za iznose označene `proposed`; zadano ne objavljuje ništa neodlučeno.
    'publish_proposed' => (bool) env('PRICING_PUBLISH_PROPOSED', false),
    // Adresa za upite o cijeni; bez nje se dugme "Javite nam se" ne prikazuje.
    'contact_email' => env('SALES_CONTACT_EMAIL'),
    // Dugme plana kad je cijena postavljena (prijava/otvaranje škole).
    'cta_route' => 'filament.practice.auth.login',
    // Limiti iz config/plans.php koje kod zaista provodi (EntitlementService), redoslijedom prikaza.
    'show_limits' => ['students', 'instructors', 'vehicles', 'lessons_per_month', 'messages_per_month'],
    // Funkcije iz config/plans.php koje kod zaista provjerava (hasFeature).
    'show_features' => ['self_booking', 'parent_access', 'online_payments', 'api_access'],
    // Kanali iz config/plans.php (osim e-pošte, koja je uvijek dozvoljena).
    'show_channels' => ['telegram', 'viber', 'sms'],
    'plans' => [
        'start' => ['plan_code' => 'start', 'price' => ['BAM' => 69, 'EUR' => 35], 'extra_location' => null, 'trial_days' => 'plans', 'proposed' => false],
        'pro' => ['plan_code' => 'pro', 'price' => ['BAM' => 139, 'EUR' => 71], 'extra_location' => null, 'trial_days' => null, 'proposed' => false],
        'business' => ['plan_code' => 'business', 'price' => ['BAM' => 249, 'EUR' => 127], 'extra_location' => null, 'trial_days' => null, 'proposed' => false],
    ],
];
