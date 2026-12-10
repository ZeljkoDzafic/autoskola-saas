<?php

return [
    'title' => 'API access',
    'create' => 'New key',
    'name' => 'Name',
    'scopes' => 'Scopes',
    'lifetime' => 'Valid (days)',
    'prefix' => 'Prefix',
    'expires' => 'Expires',
    'last_used' => 'Last used',
    'rotate' => 'Rotate',
    'revoke' => 'Revoke',
    'revoked' => 'revoked',
    'expired' => 'expired',
    'rotate_confirm' => 'Rotation creates a new key; the old one stays valid for 24 h. Continue?',
    'revoke_confirm' => 'A revoked key stops working immediately. Continue?',
    'secret_title' => 'New key',
    'secret_hint' => 'The key is shown only now and cannot be read again. Store it safely.',
    'dismiss' => 'Hide',
    'not_in_plan' => 'API access is not included in the school\'s plan.',
    'docs' => [
        'title' => 'Vozačka API documentation',
        'intro' => 'Read-only school API for partners. The documentation is generated from the OpenAPI contract.',
        'auth' => 'Authentication: school key in the Authorization: Bearer or X-Api-Key header. Every key has scopes, an expiry and a request rate limit.',
        'raw' => 'OpenAPI contract (YAML)',
    ],
];
