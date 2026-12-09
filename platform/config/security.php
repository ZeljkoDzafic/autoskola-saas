<?php

return [
    /*
     * Dvostepena prijava (kod na e-mail) obavezna za osoblje u Practice i Platform panelu.
     * Produkcija: true (deploy:check to provjerava). Lokalno i u testovima: false.
     */
    'staff_mfa_required' => (bool) env('STAFF_MFA_REQUIRED', false),
];
