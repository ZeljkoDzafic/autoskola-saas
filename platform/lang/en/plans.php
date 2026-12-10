<?php

return [
    'title' => 'Plan and usage',
    'effective' => 'Effective plan: :plan',
    'degraded' => 'Plan :plan does not apply (:status); Free plan limits are in effect.',
    'state' => [
        'none' => 'no subscription',
        'unknown_plan' => 'unknown plan',
        'trial_expired' => 'trial expired',
        'lapsed' => 'paid period expired',
        'cancelled' => 'subscription cancelled',
    ],
    'resource' => 'Resource',
    'used' => 'Used',
    'max' => 'Limit',
    'unlimited' => 'unlimited',
    'reached' => 'limit reached',
    'near' => 'near the limit',
    'features_title' => 'Features in plan',
    'self_serve' => 'You can change the plan here.',
    'manual_change' => 'The plan is changed by the platform administrator; self-service subscription billing is not enabled yet.',
    'exceeded' => 'Plan :plan allows at most :max for: :limit. Contact the administrator for a higher plan.',
    'not_in_plan' => 'Feature :feature is not included in plan :plan.',
    'limits' => [
        'students' => 'active learners',
        'instructors' => 'active instructors',
        'vehicles' => 'active vehicles',
        'lessons_per_month' => 'driving lessons per month',
        'messages_per_month' => 'messages (SMS, Viber, Telegram) per month',
    ],
    'features' => [
        'self_booking' => 'self-booking',
        'parent_access' => 'parent access',
        'online_payments' => 'online payments',
        'api_access' => 'API access',
    ],
];
