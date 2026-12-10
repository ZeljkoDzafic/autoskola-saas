<?php

return [
    'title' => 'Računi i plaćanje',
    'paid' => 'Plaćeno',
    'remaining' => 'Preostalo',
    'none' => 'Nema računa.',
    'pay' => 'Plati online',
    'next_installment' => 'Plati samo narednu ratu',
    'unavailable' => 'Online plaćanje trenutno nije dostupno. Uplatite u školi.',
    'redirect_title' => 'Prelazak na plaćanje',
    'redirect_notice' => 'Bit ćete preusmjereni na stranicu platnog servisa. Podaci o kartici se ne unose kod nas.',
    'continue' => 'Nastavi na plaćanje',
    'back' => 'Nazad na račune',
    'return' => [
        'success' => 'Hvala. Uplata se potvrđuje, status računa se ažurira kad banka potvrdi.',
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
        'partial' => 'djelimično',
        'overdue' => 'kasni',
        'open' => 'otvorena',
    ],
    'errors' => [
        'unavailable' => 'Online plaćanje nije dostupno.',
        'invoice' => 'Račun se ne može platiti online.',
        'nothing_due' => 'Nema ništa za naplatu.',
    ],
    'refund' => [
        'action' => 'Povrat uplate',
        'reason' => 'Razlog povrata',
        'confirm' => 'Vraća se cijeli iznos online uplate polazniku. Nastaviti?',
        'done' => 'Povrat je izvršen.',
        'failed' => [
            'not_confirmed' => 'Automatski povrat još nije potvrđen kod provajdera. Izvršite povrat u portalu provajdera.',
            'declined' => 'Provajder je odbio povrat.',
            'unavailable' => 'Provajder trenutno nije dostupan.',
        ],
        'rejected' => [
            'not_paid' => 'Uplata nije u statusu plaćeno.',
            'not_online' => 'Uplata nije izvršena online.',
            'fiscalized' => 'Račun je fiskalizovan; potreban je storno.',
            'already' => 'Povrat je već evidentiran.',
            'gateway_unavailable' => 'Povrat nije dostupan.',
        ],
    ],
];
