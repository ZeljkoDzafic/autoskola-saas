<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Zahtjev ispitanika (pristup, ispravka, brisanje, prigovor) sa javne stranice /zahtjev-podataka, poslat na
 * LEGAL_PRIVACY_EMAIL. Ne čuva se u bazi (brisanje i izvoz naloga imaju poseban tok: account_requests).
 */
final class DataRequestMail extends Mailable
{
    public function __construct(public readonly string $kind, public readonly string $senderName, public readonly string $contact, public readonly string $details) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[zahtjev-podataka] '.$this->kind, replyTo: [new Address($this->contact, $this->senderName)]);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.data-request');
    }
}
