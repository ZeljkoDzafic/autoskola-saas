<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\Exceptions\ChannelNotConfigured;
use App\Domain\Messaging\MessagingChannel;
use Illuminate\Support\Facades\Mail;

final class EmailChannel implements MessagingChannel
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config) {}

    public function key(): string
    {
        return 'email';
    }

    public function isUsable(): bool
    {
        return ($this->config['enabled'] ?? false) === true && config('mail.default') !== 'log';
    }

    public function send(string $recipient, string $text): string
    {
        if (! $this->isUsable()) {
            throw ChannelNotConfigured::for('email');
        }
        Mail::raw($text."\n\n— ".config('app.name')." (".config('app.domain').")", static fn ($message) => $message->to($recipient)->subject(__('messaging.subject')));

        return 'email-accepted';
    }
}
