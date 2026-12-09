<?php

return [
    'payment' => 'Payment',
    'payments' => 'Payments',
    'payment_date' => 'Payment date',
    'reference' => 'Reference',
    'confirmed' => 'Confirmed payments',
    'balance' => 'Balance',
    'currency_required' => 'Set the invoice currency before recording a payment.',
    'currency_locked' => 'The currency is locked because this invoice has payments.',
    'fiscalize' => 'Fiscalize',
    'fiscalize_confirm' => 'The fiscal receipt is sent to the tax authority and cannot be undone from this application. Continue?',
    'fiscalized' => 'Invoice fiscalized.',
    'fiscalization_failed' => 'Fiscalization failed. The invoice stays unfiscalized; check the fiscalization settings or contact support.',
    'fiscal_receipt_number' => 'Fiscal number',
    'installments' => [
        'title' => 'Installments',
        'create' => 'Installment plan',
        'count' => 'Number of installments',
        'first_due' => 'First due date',
        'created' => 'Installment plan created.',
        'failed' => 'An installment plan cannot be created for this invoice.',
        'overdue' => 'overdue :count',
    ],
    'status' => [
        'pending' => 'Pending',
        'paid' => 'Confirmed',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ],
];
