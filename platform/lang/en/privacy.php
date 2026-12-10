<?php

return [
    'erased_first_name' => 'Deleted',
    'erased_last_name' => 'learner',
    'legal_note' => 'This is a recommendation for review: legal deadlines and record-retention duties are not confirmed (lawyer).',
    'mail' => [
        'subject' => [
            'erasure' => 'Account deletion',
            'export' => 'Data export',
        ],
        'intro' => [
            'erasure' => 'You requested deletion of your Vozačka account. Confirm by opening the link:',
            'export' => 'You requested an export of your Vozačka data. Confirm by opening the link:',
        ],
        'expires' => 'The link is valid for :hours h and can be used once.',
        'ignore' => 'If you did not make this request, ignore this message.',
    ],
    'request' => [
        'title' => [
            'erasure' => 'Account deletion',
            'export' => 'Data export',
        ],
        'intro' => [
            'erasure' => 'Enter the account e-mail. If the account exists, we will send a confirmation link. Data is anonymised after the cancellation period.',
            'export' => 'Enter the account e-mail. If the account exists, we will send a link to download your data.',
        ],
        'send' => 'Send link',
    ],
    'requested' => [
        'title' => 'Check your e-mail',
        'body' => 'If a learner account exists for this address, we sent a confirmation link. The response is the same for every address.',
    ],
    'confirm' => [
        'title' => [
            'erasure' => 'Account deletion',
            'export' => 'Data export',
        ],
        'body' => [
            'erasure' => 'After confirmation the account is anonymised in :days days; until then you can cancel. Records the school must keep remain without your identity.',
            'export' => 'Confirming downloads a file with your data. The link can be used only once.',
        ],
        'button' => [
            'erasure' => 'Confirm deletion',
            'export' => 'Download data',
        ],
    ],
    'scheduled' => [
        'title' => 'Deletion scheduled',
        'body' => 'The account will be anonymised on :date. Until then you can cancel in the portal.',
    ],
    'invalid' => [
        'title' => 'Link not valid',
        'body' => 'The link expired, was already used or is invalid. Submit a new request.',
    ],
    'consent' => [
        'exam_messages' => [
            'text' => 'I agree that the school sends me reminders and messages about exams. I can withdraw consent at any time.',
        ],
    ],
    'portal' => [
        'title' => 'Privacy',
        'consent_title' => 'Exam messages',
        'notice_version' => 'Text version: :version',
        'consent_on' => 'Consent given :date',
        'consent_off' => 'Consent not given',
        'grant' => 'Give consent',
        'revoke' => 'Withdraw consent',
        'export_title' => 'Data export',
        'export_body' => 'Download all data we hold about you as JSON.',
        'export' => 'Download data',
        'erase_title' => 'Account deletion',
        'erase_body' => 'The account is anonymised after :days days; until then you can cancel.',
        'password' => 'Password',
        'phrase' => 'Type OBRISI',
        'erase' => 'Confirm deletion',
        'pending' => 'Deletion scheduled for :date',
        'cancel' => 'Cancel deletion',
        'bad_password' => 'Wrong password.',
        'not_erasable' => 'This account cannot be deleted here.',
        'scheduled' => 'Deletion scheduled.',
        'cancelled' => 'Deletion cancelled.',
        'saved' => 'Setting saved.',
    ],
];
