<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\SubscriptionPayment;
use App\Support\Brand;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Podsjetnik za otvoren rucni nalog za uplatu pretplate. Ne sadrzi podatke o racunu primaoca (oni su na stranici Pretplata). */
final class SubscriptionPaymentReminder extends Mailable
{
    public function __construct(public readonly SubscriptionPayment $payment, string $locale)
    {
        $this->locale($locale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('subscription.pay.reminder.subject', ['reference' => $this->payment->reference_number], $this->locale));
    }

    public function content(): Content
    {
        $params = [
            'amount' => number_format($this->payment->amount_minor / 100, 2, ',', '.').' '.trim($this->payment->currency),
            'due' => $this->payment->due_on?->format('d.m.Y.') ?? '',
            'reference' => $this->payment->reference_number,
        ];
        $overdue = $this->payment->due_on !== null && $this->payment->due_on->isPast();

        return new Content(text: 'mail.subscription-payment-reminder', with: ['params' => $params, 'overdue' => $overdue, 'signature' => Brand::signature()]);
    }
}
