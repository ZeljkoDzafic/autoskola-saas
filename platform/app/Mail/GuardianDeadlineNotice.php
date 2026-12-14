<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Brand;
use App\Support\MailRotation\Concerns\HasMailPriority;
use App\Support\MailRotation\MessagePriority;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Neutralna obavijest skrbniku maloljetnog polaznika o roku (bez vrste roka, zbog zdravstvenih podataka). Tekst je lokalizovan jezikom polaznika. */
final class GuardianDeadlineNotice extends Mailable
{
    use HasMailPriority;

    public function __construct(public readonly string $studentName, public readonly string $date, string $locale)
    {
        $this->locale($locale);
    }

    public function envelope(): Envelope
    {
        // Set at send time (not in the constructor), so queueing the mailable later stays serializable.
        $this->mailPriority(MessagePriority::Normal);

        return new Envelope(subject: (string) __('wave4.guardian_notice.subject', [], $this->locale));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.guardian-deadline-notice', with: ['signature' => Brand::signature()]);
    }
}
