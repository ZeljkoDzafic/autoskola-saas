<?php

return [
    'title' => 'Learner progress',
    'readonly' => 'view only, nothing can be changed',
    'valid_until' => 'Access is valid until :date.',
    'staff' => [
        'invite' => 'Parent access',
        'legal' => 'Access is for minor learners only, read-only and time-limited. The legal basis and age of majority are not confirmed (lawyer).',
        'name' => 'Parent or guardian name',
        'relationship' => 'Relationship',
        'parent' => 'Parent',
        'legal_guardian' => 'Legal guardian',
        'basis' => 'Consent basis',
        'written_on_file' => 'Written consent on file',
        'in_person' => 'In person at the school',
        'consent' => 'I confirm that I have recorded the consent of the parent or guardian and of the learner.',
        'notify_deadlines' => 'Email the parent deadline notices',
        'notify_deadlines_hint' => 'Requires an email address and recorded consent; the message does not contain the type of deadline.',
        'created' => 'Link created, shown only now. Send it to the parent:',
        'revoke' => 'Revoke parent access',
        'revoked' => 'Access revoked.',
        'rejected' => [
            'not_minor' => 'The learner is not a minor or has no date of birth.',
            'invalid' => 'Invalid data.',
            'email_required' => 'A valid parent email is required for deadline notices.',
        ],
    ],
];
