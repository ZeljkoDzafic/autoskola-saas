<?php

return [
    'payment' => 'Uplata',
    'payments' => 'Uplate',
    'payment_date' => 'Datum uplate',
    'reference' => 'Referenca',
    'confirmed' => 'Potvrđeno uplaćeno',
    'balance' => 'Saldo',
    'currency_required' => 'Unesi valutu fakture prije knjiženja uplate.',
    'currency_locked' => 'Valuta je zaključana jer faktura ima evidentirane uplate.',
    'fiscalize' => 'Fiskalizuj',
    'fiscalize_confirm' => 'Fiskalni račun se šalje poreskoj upravi i ne može se poništiti iz ove aplikacije. Nastaviti?',
    'fiscalized' => 'Račun je fiskalizovan.',
    'fiscalization_failed' => 'Fiskalizacija nije uspjela. Račun ostaje nefiskalizovan; provjeri postavke fiskalizacije ili kontaktiraj podršku.',
    'fiscal_receipt_number' => 'Fiskalni broj',
    'installments' => [
        'title' => 'Rate',
        'create' => 'Plan rata',
        'count' => 'Broj rata',
        'first_due' => 'Rok prve rate',
        'created' => 'Plan rata je kreiran.',
        'failed' => 'Plan rata nije moguće kreirati za ovu fakturu.',
        'overdue' => 'kasni :count',
    ],
    'status' => [
        'pending' => 'Na čekanju',
        'paid' => 'Potvrđena',
        'failed' => 'Neuspjela',
        'refunded' => 'Refundirana',
    ],
];
