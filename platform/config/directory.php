<?php

declare(strict_types=1);

return [
    /*
     * Poznati gradovi za stranice /autoskole/{grad}. Grad sa skolama (preuzetim ili neprezetim profilima) uvijek ima stranicu;
     * grad sa ove liste bez skola dobija stranicu sa praznim stanjem (noindex, van sitemap-a) umjesto 404. Samo imena mjesta, bez podataka o skolama.
     */
    'known_cities' => [
        'Sarajevo', 'Banja Luka', 'Tuzla', 'Zenica', 'Mostar', 'Bijeljina', 'Brčko', 'Prijedor', 'Doboj', 'Trebinje', 'Bihać', 'Travnik',
        'Cazin', 'Livno', 'Goražde', 'Zvornik', 'Gradiška', 'Konjic', 'Visoko', 'Gračanica', 'Lukavac', 'Živinice', 'Maglaj', 'Srebrenik',
        'Beograd', 'Zagreb', 'Podgorica', 'Skopje', 'Ljubljana',
    ],
];
