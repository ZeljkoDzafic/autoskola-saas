<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

interface MessagingChannel
{
    public function key(): string;

    /** Ukljucen zastavicom I sa svim potrebnim kljucevima; inace se kanal nikad ne koristi. */
    public function isUsable(): bool;

    /** @throws Exceptions\ChannelNotConfigured|Exceptions\ChannelDeliveryFailed */
    public function send(string $recipient, string $text): string;
}
