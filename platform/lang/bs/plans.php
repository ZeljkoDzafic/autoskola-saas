<?php

return [
    'title' => 'Plan i potrošnja',
    'effective' => 'Važeći plan: :plan',
    'degraded' => 'Plan :plan se ne primjenjuje (:status), važe ograničenja Free plana.',
    'state' => [
        'none' => 'bez pretplate',
        'unknown_plan' => 'nepoznat plan',
        'trial_expired' => 'probni period je istekao',
        'lapsed' => 'plaćeni period je istekao',
        'cancelled' => 'pretplata je otkazana',
    ],
    'resource' => 'Resurs',
    'used' => 'Iskorišteno',
    'max' => 'Ograničenje',
    'unlimited' => 'bez ograničenja',
    'reached' => 'ograničenje dostignuto',
    'near' => 'blizu ograničenja',
    'features_title' => 'Funkcije u planu',
    'self_serve' => 'Plan možete mijenjati ovdje.',
    'manual_change' => 'Plan mijenja administrator platforme; samostalna naplata pretplate još nije uključena.',
    'exceeded' => 'Plan :plan dozvoljava najviše :max za: :limit. Obratite se administratoru za viši plan.',
    'not_in_plan' => 'Funkcija :feature nije uključena u plan :plan.',
    'limits' => [
        'students' => 'aktivni polaznici',
        'instructors' => 'aktivni instruktori',
        'vehicles' => 'aktivna vozila',
        'lessons_per_month' => 'termini vožnje mjesečno',
        'messages_per_month' => 'poruke (SMS, Viber, Telegram) mjesečno',
    ],
    'features' => [
        'self_booking' => 'samozakazivanje',
        'parent_access' => 'pristup roditelja',
        'online_payments' => 'online plaćanje',
        'api_access' => 'API pristup',
    ],
];
