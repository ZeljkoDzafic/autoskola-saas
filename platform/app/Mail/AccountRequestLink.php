<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Brand;
use App\Support\MailRotation\Concerns\HasMailPriority;
use App\Support\MailRotation\MessagePriority;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Jednokratna potpisana veza za potvrdu zahtjeva za brisanje/izvoz naloga (B1). Tekst je lokalizovan jezikom naloga. */
final class AccountRequestLink extends Mailable
{
    use HasMailPriority;

    public function __construct(public readonly string $kind, public readonly string $link, public readonly int $hours, string $locale)
    {
        $this->locale($locale);
    }

    public function envelope(): Envelope
    {
        // Set at send time (not in the constructor), so queueing the mailable later stays serializable.
        $this->mailPriority(MessagePriority::Critical);

        return new Envelope(subject: (string) __('privacy.mail.subject.'.$this->kind, [], $this->locale));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.account-request', with: ['signature' => Brand::signature()]);
    }
}
