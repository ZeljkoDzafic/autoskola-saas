<?php

return [
    'title' => 'Invoices and payment',
    'paid' => 'Paid',
    'remaining' => 'Remaining',
    'none' => 'No invoices.',
    'pay' => 'Pay online',
    'next_installment' => 'Pay only the next installment',
    'unavailable' => 'Online payment is currently unavailable. Pay at the school.',
    'redirect_title' => 'Continue to payment',
    'redirect_notice' => 'You will be redirected to the payment service page. Card details are never entered with us.',
    'continue' => 'Continue to payment',
    'back' => 'Back to invoices',
    'return' => [
        'success' => 'Thank you. The payment is being confirmed; the invoice status updates when the bank confirms.',
        'cancelled' => 'Payment cancelled. Nothing was charged.',
    ],
    'invoice' => [
        'draft' => 'Draft',
        'issued' => 'Issued',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
    ],
    'installment' => [
        'paid' => 'paid',
        'partial' => 'partial',
        'overdue' => 'overdue',
        'open' => 'open',
    ],
    'errors' => [
        'unavailable' => 'Online payment is unavailable.',
        'invoice' => 'This invoice cannot be paid online.',
        'nothing_due' => 'Nothing is due.',
    ],
    'refund' => [
        'action' => 'Refund payment',
        'reason' => 'Refund reason',
        'confirm' => 'The full amount of the online payment is refunded to the learner. Continue?',
        'done' => 'Refund completed.',
        'failed' => [
            'not_confirmed' => 'Automatic refunds are not yet confirmed with the provider. Refund in the provider portal.',
            'declined' => 'The provider declined the refund.',
            'unavailable' => 'The provider is currently unavailable.',
        ],
        'rejected' => [
            'not_paid' => 'The payment is not in paid status.',
            'not_online' => 'The payment was not made online.',
            'fiscalized' => 'The invoice is fiscalized; a storno is required.',
            'already' => 'A refund is already recorded.',
            'gateway_unavailable' => 'Refunds are unavailable.',
        ],
    ],
];
