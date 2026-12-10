<?php

// Kanali podsjetnika/obavijesti. SVE je iskljuceno dok nisu ukljucene zastavice I postavljeni kljucevi
// (fail-closed). Vrijednosti dolaze iz okruzenja; ne upisivati ih u repo.
return [
    'reminder_hours_before' => (int) env('REMINDER_HOURS_BEFORE', 24),

    'channels' => [
        'email' => [
            'enabled' => (bool) env('MESSAGING_EMAIL_ENABLED', false),
        ],
        'sms' => [
            'enabled' => (bool) env('MESSAGING_SMS_ENABLED', false),
            'driver' => 'infobip',
            'api_key' => env('INFOBIP_API_KEY'),
            'base_url' => env('INFOBIP_BASE_URL'),
            'sender' => env('INFOBIP_SMS_SENDER'),
        ],
        'viber' => [
            'enabled' => (bool) env('MESSAGING_VIBER_ENABLED', false),
            'driver' => 'viber',
            'auth_token' => env('VIBER_AUTH_TOKEN'),
            'sender' => env('VIBER_SENDER_NAME'),
            // Viber chatURI javnog naloga (za deep link); potpis webhooka koristi auth_token.
            'chat_uri' => env('VIBER_CHAT_URI'),
            'base_url' => env('VIBER_BASE_URL', 'https://chatapi.viber.com'),
        ],
        'telegram' => [
            'enabled' => (bool) env('MESSAGING_TELEGRAM_ENABLED', false),
            'driver' => 'telegram',
            'bot_token' => env('TELEGRAM_BOT_TOKEN'),
            // Webhook /webhooks/telegram radi samo uz secret_token (setWebhook) i korisnicko ime bota za deep link.
            'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
            'bot_username' => env('TELEGRAM_BOT_USERNAME'),
            'base_url' => env('TELEGRAM_BASE_URL', 'https://api.telegram.org'),
        ],
    ],
];
