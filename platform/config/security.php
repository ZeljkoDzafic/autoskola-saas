<?php

return [
    /*
     * Dvostepena prijava (kod na e-mail) obavezna za osoblje u Practice i Platform panelu.
     * Produkcija: true (deploy:check to provjerava). Lokalno i u testovima: false.
     */
    'staff_mfa_required' => (bool) env('STAFF_MFA_REQUIRED', false),

    /*
     * Politika za vlasnika skole (rola `owner`): TOTP je obavezan. Bez njega vlasnik smije samo na profil (gdje ga ukljucuje) i odjavu.
     * Podrazumijevano iskljuceno; ukljuciti u produkciji nakon pilota.
     */
    'owner_totp_required' => (bool) env('OWNER_TOTP_REQUIRED', false),

    /*
     * Demo podaci (DemoSeeder) su dozvoljeni lokalno i na staging/demo instanci sa DEMO_SEED_ENABLED=true.
     * Nikad ne ukljucivati na produkciji sa stvarnim autoskolama; seeder dodatno odbija bazu sa tudjim organizacijama.
     */
    'demo_seed_enabled' => (bool) env('DEMO_SEED_ENABLED', false),
];
