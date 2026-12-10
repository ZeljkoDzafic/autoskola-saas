<?php

// Online naplata. ISKLJUCENO dok nisu ukljucena zastavica i svi kredencijali (fail-closed). Vrijednosti iz okruzenja.
return [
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
