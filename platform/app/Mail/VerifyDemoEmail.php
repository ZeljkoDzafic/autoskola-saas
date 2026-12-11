<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Brand;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Potpisana veza za potvrdu e-mail adrese naloga otvorenog kroz javni demo test. Tekst je lokalizovan jezikom naloga. */
final class VerifyDemoEmail extends Mailable
{
    public function __construct(public readonly string $link, public readonly int $hours, string $locale)
    {
        $this->locale($locale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('training.demo.verify.mail_subject', [], $this->locale));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.verify-demo-email', with: ['signature' => Brand::signature()]);
    }
}
