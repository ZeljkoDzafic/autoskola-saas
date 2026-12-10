<?php

return [
    'title' => 'Dostop do API',
    'create' => 'Nov ključ',
    'name' => 'Naziv',
    'scopes' => 'Dovoljenja',
    'lifetime' => 'Velja (dni)',
    'prefix' => 'Predpona',
    'expires' => 'Poteče',
    'last_used' => 'Zadnja uporaba',
    'rotate' => 'Rotiraj',
    'revoke' => 'Prekliči',
    'revoked' => 'preklican',
    'expired' => 'potekel',
    'rotate_confirm' => 'Z rotacijo nastane nov ključ; stari velja še 24 h. Nadaljevati?',
    'revoke_confirm' => 'Preklican ključ takoj preneha delovati. Nadaljevati?',
    'secret_title' => 'Nov ključ',
    'secret_hint' => 'Ključ je prikazan samo zdaj in ga ni mogoče znova prebrati. Shranite ga na varno.',
    'dismiss' => 'Skrij',
    'not_in_plan' => 'Dostop do API ni vključen v načrt šole.',
    'docs' => [
        'title' => 'Dokumentacija API Vozačka',
        'intro' => 'API šole samo za branje za partnerje. Dokumentacija je ustvarjena iz pogodbe OpenAPI.',
        'auth' => 'Overitev: ključ šole v glavi Authorization: Bearer ali X-Api-Key. Vsak ključ ima dovoljenja, rok veljavnosti in omejitev števila zahtev.',
        'raw' => 'Pogodba OpenAPI (YAML)',
    ],
];
