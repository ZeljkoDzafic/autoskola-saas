<?php

// Podsjetnici na rokove polaznika i rate (TOP 5 pametnih dorada). Sve granice su konfigurabilne; nijedan rok niti trajanje
// dokumenta nije hardkodirano kao sluzbeni propis (skola unosi datume sama). Poruke su neutralne: bez iznosa, vrste roka i
// zdravstvenih podataka, jer se prikazuju na zakljucanom ekranu. Slanje ide kroz postojece kanale i pristanke (StudentMessenger).
return [
    // Slanje samo u ovom satnom prozoru (lokalno vrijeme skole), da podsjetnik ne stize noću.
    'send_from_hour' => (int) env('REMINDER_SEND_FROM_HOUR', 8),
    'send_until_hour' => (int) env('REMINDER_SEND_UNTIL_HOUR', 20),

    'deadlines' => [
        // Ponudjeni tipovi roka (slobodan tekst je moguc kroz tip "other" + naziv). Prevodi: smart.deadline.kind.*
        'kinds' => ['medical', 'enrollment', 'theory_exam', 'driving_exam', 'document', 'other'],
        // Tipovi koji se u porukama nikad ne imenuju (zdravstveni podatak); poruka kaze samo "rok".
        'sensitive_kinds' => ['medical'],
        // Rok se smatra "uskoro" u ovom broju dana (nadzorna lista i obavijest skoli).
        'warning_days' => (int) env('DEADLINE_WARNING_DAYS', 30),
        // Polaznik dobija po jedan podsjetnik za najmanji prozor koji obuhvata preostale dane (npr. 7 pa 1).
        'student_reminder_days' => [7, 1],
        // Dnevna e-posta skolskim administratorima (isto pravilo kao VEHICLE_ALERTS_ENABLED).
        'school_emails' => (bool) env('DEADLINE_ALERTS_ENABLED', false),
        // E-posta skrbniku maloljetnog polaznika, samo uz pristanak zabiljezen pri izdavanju roditeljske veze.
        'guardian_emails' => (bool) env('DEADLINE_GUARDIAN_EMAILS_ENABLED', false),
    ],

    'installments' => [
        // Podsjetnik prije dospijeca (dana) i poslije dospijeca (dana); po jedna poruka za svaki prozor.
        'before_days' => [3],
        'overdue_after_days' => [1],
        // Poslije ovolikog kasnjenja automatski podsjetnici staju (dalja naplata je odluka skole, ne sistema).
        'overdue_notice_max_days' => 30,
    ],
];
