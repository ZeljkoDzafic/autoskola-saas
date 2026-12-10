<?php

return [
    'title' => 'Računi i plaćanje',
    'paid' => 'Plaćeno',
    'remaining' => 'Preostalo',
    'none' => 'Nema računa.',
    'pay' => 'Plati online',
    'next_installment' => 'Plati samo sljedeću ratu',
    'unavailable' => 'Online plaćanje trenutno nije dostupno. Uplatite u školi.',
    'redirect_title' => 'Prijelaz na plaćanje',
    'redirect_notice' => 'Bit ćete preusmjereni na stranicu platnog servisa. Podaci o kartici ne unose se kod nas.',
    'continue' => 'Nastavi na plaćanje',
    'back' => 'Natrag na račune',
    'return' => [
        'success' => 'Hvala. Uplata se potvrđuje, status računa ažurira se kad banka potvrdi.',
        'cancelled' => 'Plaćanje je otkazano. Ništa nije naplaćeno.',
    ],
    'invoice' => [
        'draft' => 'Nacrt',
        'issued' => 'Izdan',
        'paid' => 'Plaćen',
        'overdue' => 'Kasni',
        'cancelled' => 'Otkazan',
    ],
    'installment' => [
        'paid' => 'plaćena',
        'partial' => 'djelomično',
        'overdue' => 'kasni',
        'open' => 'otvorena',
    ],
    'errors' => [
        'unavailable' => 'Online plaćanje nije dostupno.',
        'invoice' => 'Račun se ne može platiti online.',
        'nothing_due' => 'Nema ničega za naplatu.',
    ],
    'refund' => [
        'action' => 'Povrat uplate',
        'reason' => 'Razlog povrata',
        'confirm' => 'Vraća se cijeli iznos online uplate polazniku. Nastaviti?',
        'done' => 'Povrat je izvršen.',
        'failed' => [
            'not_confirmed' => 'Automatski povrat još nije potvrđen kod pružatelja. Izvršite povrat u portalu pružatelja.',
            'declined' => 'Pružatelj je odbio povrat.',
            'unavailable' => 'Pružatelj trenutno nije dostupan.',
        ],
        'rejected' => [
            'not_paid' => 'Uplata nije u statusu plaćeno.',
            'not_online' => 'Uplata nije izvršena online.',
            'fiscalized' => 'Račun je fiskaliziran; potreban je storno.',
            'already' => 'Povrat je već evidentiran.',
            'gateway_unavailable' => 'Povrat nije dostupan.',
        ],
    ],
];
