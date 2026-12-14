<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Brand;
use App\Support\MailRotation\Concerns\HasMailPriority;
use App\Support\MailRotation\MessagePriority;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Obavijest instruktoru o njegovim polaznicima koji dugo nisu vjezbali ili im rezultati padaju. Samo za planiranje razgovora. */
final class InstructorRiskNotice extends Mailable
{
    use HasMailPriority;

    /** @param list<array{name: string, reason: string}> $students */
    public function __construct(public readonly string $instructorName, public readonly array $students) {}

    public function envelope(): Envelope
    {
        // Set at send time (not in the constructor), so queueing the mailable later stays serializable.
        $this->mailPriority(MessagePriority::Normal);

        return new Envelope(subject: (string) __('wave4.risk.mail_subject'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.instructor-risk-notice', with: ['signature' => Brand::signature()]);
    }
}
