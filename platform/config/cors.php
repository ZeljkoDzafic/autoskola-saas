<?php

// CORS samo za API simulatora (web simulator sa drugog izvora salje Bearer token, bez kolacica). Zadano: nijedan vanjski izvor.
return [
    'paths' => ['simulator/v1/*'],
    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('SIMULATOR_ALLOWED_ORIGINS', ''))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Organization-ID'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
