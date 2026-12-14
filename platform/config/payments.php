<?php

// Online naplata. ISKLJUCENO dok nisu ukljucena zastavica i svi kredencijali (fail-closed). Vrijednosti iz okruzenja.
//
// Izbor nacina naplate je iskljucivo konfiguracija (PAYMENTS_DRIVER), vidi docs/PAYMENTS.md:
//   manual (zadano) - uplatnica/virman + rucna potvrda platformskog admina; ne trazi nikakve kljuceve
//   monri           - kartice (Monri WebPay); aktivan samo uz MONRI_ENABLED + kljuceve
//   stripe          - kartice (Stripe Checkout); aktivan samo uz STRIPE_SECRET_KEY + STRIPE_WEBHOOK_SECRET
// Vrijedi za OBA toka: pretplatu skole platformi i online placanje racuna polaznika. Nepoznat ili neaktivan driver ne aktivira nista.
return [
    'driver' => env('PAYMENTS_DRIVER', 'manual'),

    // Rucno placanje pretplate: primalac je platforma (LEGAL_COMPANY_*), racun banke iz okruzenja.
    'manual' => [
        'bank_name' => env('PAYMENTS_MANUAL_BANK_NAME'),
        'bank_account' => env('PAYMENTS_MANUAL_BANK_ACCOUNT'),
        'due_days' => (int) env('PAYMENTS_MANUAL_DUE_DAYS', 7),
        'reminder_days_before' => (int) env('PAYMENTS_MANUAL_REMINDER_DAYS_BEFORE', 2),
    ],

    'company' => [
        'name' => env('LEGAL_COMPANY_NAME'),
        'legal_name' => env('LEGAL_COMPANY_LEGAL_NAME'),
        'address' => env('LEGAL_COMPANY_ADDRESS'),
        'email' => env('LEGAL_COMPANY_EMAIL'),
        'registration_no' => env('LEGAL_COMPANY_REGISTRATION_NO'),
        'tax_id' => env('LEGAL_COMPANY_TAX_ID'),
    ],

    // Stripe Checkout preko HTTP API-ja (bez stripe-php). Webhook: Stripe-Signature.
    'stripe' => [
        'secret_key' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'api_base' => env('STRIPE_API_BASE', 'https://api.stripe.com'),
        'webhook_tolerance_seconds' => (int) env('STRIPE_WEBHOOK_TOLERANCE', 300),
    ],

    'monri' => [
        'enabled' => (bool) env('MONRI_ENABLED', false),
        'authenticity_token' => env('MONRI_AUTHENTICITY_TOKEN'),
        'merchant_key' => env('MONRI_MERCHANT_KEY'),
        'base_url' => env('MONRI_BASE_URL', 'https://ipgtest.monri.com'),
        'callback_tolerance_seconds' => (int) env('MONRI_CALLBACK_TOLERANCE', 600),
        // Povrat: API poziv nije implementiran (nepotvrdjeno); ova zastavica ne aktivira nista dok se adapter ne dovrsi.
        'refunds_enabled' => (bool) env('MONRI_REFUNDS_ENABLED', false),
    ],

    // Selektor gatewaya za povrat: 'monri' (podrazumijevano) ili 'fake' (samo lokalno/testovi; u produkciji se ignorise).
    'refund_driver' => env('PAYMENTS_REFUND_DRIVER', 'monri'),
];
