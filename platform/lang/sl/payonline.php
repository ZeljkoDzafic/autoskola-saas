<?php

return [
    'title' => 'Računi in plačilo',
    'paid' => 'Plačano',
    'remaining' => 'Preostalo',
    'none' => 'Ni računov.',
    'pay' => 'Plačaj prek spleta',
    'next_installment' => 'Plačaj samo naslednji obrok',
    'unavailable' => 'Spletno plačilo trenutno ni na voljo. Plačajte v šoli.',
    'redirect_title' => 'Prehod na plačilo',
    'redirect_notice' => 'Preusmerjeni boste na stran plačilnega servisa. Podatkov o kartici ne vnašate pri nas.',
    'continue' => 'Nadaljuj na plačilo',
    'back' => 'Nazaj na račune',
    'return' => [
        'success' => 'Hvala. Plačilo se potrjuje, stanje računa se posodobi, ko banka potrdi.',
        'cancelled' => 'Plačilo je preklicano. Nič ni bilo zaračunano.',
    ],
    'invoice' => [
        'draft' => 'Osnutek',
        'issued' => 'Izdan',
        'paid' => 'Plačan',
        'overdue' => 'Zamuja',
        'cancelled' => 'Preklican',
    ],
    'installment' => [
        'paid' => 'plačan',
        'partial' => 'delno',
        'overdue' => 'zamuja',
        'open' => 'odprt',
    ],
    'errors' => [
        'unavailable' => 'Spletno plačilo ni na voljo.',
        'invoice' => 'Računa ni mogoče plačati prek spleta.',
        'nothing_due' => 'Ni ničesar za plačilo.',
    ],
    'refund' => [
        'action' => 'Vračilo plačila',
        'reason' => 'Razlog vračila',
        'confirm' => 'Vrne se celoten znesek spletnega plačila kandidatu. Nadaljevati?',
        'done' => 'Vračilo je izvedeno.',
        'failed' => [
            'not_confirmed' => 'Samodejno vračilo pri ponudniku še ni potrjeno. Vračilo izvedite v portalu ponudnika.',
            'declined' => 'Ponudnik je vračilo zavrnil.',
            'unavailable' => 'Ponudnik trenutno ni na voljo.',
        ],
        'rejected' => [
            'not_paid' => 'Plačilo ni v stanju plačano.',
            'not_online' => 'Plačilo ni bilo izvedeno prek spleta.',
            'fiscalized' => 'Račun je fiskaliziran; potreben je storno.',
            'already' => 'Vračilo je že evidentirano.',
            'gateway_unavailable' => 'Vračilo ni na voljo.',
        ],
    ],
];
