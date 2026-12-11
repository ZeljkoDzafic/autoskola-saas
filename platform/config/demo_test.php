<?php

declare(strict_types=1);

/*
 | Javni demo test (bez prijave). Ovo su sopstvena, minimalna PRIMJER pitanja koja je napisao tim Vozacke; NISU iz sluzbenog kataloga
 | niti s tudjih sajtova, ne pokrivaju propise nijedne drzave i ne sluze za pripremu ispita. Svaka stranica demo testa to jasno kaze.
 | Slika demo-stop.svg je vlastiti crtez (ne kopija znaka iz propisa ni s tudjeg sajta).
 | Tekst pitanja i objasnjenja su namjerno u konfiguraciji (srpski latinica); ne dodavati pitanja bez pregleda vlasnika sadrzaja.
 */
return [
    'retention_days' => 30,

    'questions' => [
        [
            'id' => 'q1', 'text' => 'Semafor pokazuje crveno svjetlo. Šta vozač treba da uradi?', 'image' => null,
            'options' => ['a' => 'Zaustavi vozilo ispred linije zaustavljanja ili semafora', 'b' => 'Nastavi vožnju ako ne vidi druga vozila', 'c' => 'Samo smanji brzinu i prođe'],
            'correct' => 'a',
            'explanation' => 'Crveno svjetlo znači zabranu nastavka vožnje; vozač staje i čeka da se pojavi svjetlo koje dozvoljava prolaz.',
        ],
        [
            'id' => 'q2', 'text' => 'Koje obaveze vozaču nameće znak sa natpisom STOP?', 'image' => 'demo-stop.svg',
            'options' => ['a' => 'Da samo uspori', 'b' => 'Da se potpuno zaustavi i propusti vozila na putu s prvenstvom prolaza', 'c' => 'Da zatrubi i nastavi'],
            'correct' => 'b',
            'explanation' => 'Znak STOP traži potpuno zaustavljanje, pa tek onda nastavak kad je put slobodan i prvenstvo prolaza uvaženo.',
        ],
        [
            'id' => 'q3', 'text' => 'Kako alkohol utiče na sposobnost upravljanja vozilom?', 'image' => null,
            'options' => ['a' => 'Ne utiče ako vozač vozi polako', 'b' => 'Poboljšava koncentraciju', 'c' => 'Produžava vrijeme reakcije i smanjuje pažnju'],
            'correct' => 'c',
            'explanation' => 'Alkohol usporava reakcije i slabi procjenu rastojanja i brzine, zato se alkohol i vožnja ne miješaju.',
        ],
        [
            'id' => 'q4', 'text' => 'Kolovoz je mokar. Kakav razmak prema vozilu ispred je razuman?', 'image' => null,
            'options' => ['a' => 'Veći nego na suhom kolovozu', 'b' => 'Isti kao na suhom kolovozu', 'c' => 'Manji, jer se sporije vozi'],
            'correct' => 'a',
            'explanation' => 'Na mokrom kolovozu je zaustavni put duži, pa je potreban veći razmak.',
        ],
        [
            'id' => 'q5', 'text' => 'Čemu služi sigurnosni pojas?', 'image' => null,
            'options' => ['a' => 'Samo da vozač ne bi dobio kaznu', 'b' => 'Da zadrži putnika na sjedištu i ublaži posljedice sudara', 'c' => 'Da smanji potrošnju goriva'],
            'correct' => 'b',
            'explanation' => 'Pojas drži tijelo na sjedištu pri naglom kočenju ili sudaru i smanjuje rizik od teških povreda.',
        ],
    ],
];
