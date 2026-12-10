<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Domain\Messaging\Channels\EmailChannel;
use App\Domain\Messaging\Channels\InfobipSmsChannel;
use App\Domain\Messaging\Channels\TelegramChannel;
use App\Domain\Messaging\Channels\ViberChannel;

/** Kanali po prioritetu: besplatni/opt-in prvo, SMS zadnji (najskuplji). Neuseljivi kanali se ne vracaju. */
final class ChannelRegistry
{
    public const array ORDER = ['telegram', 'viber', 'sms', 'email'];

    /** @var array<string, MessagingChannel> */
    private array $overrides = [];

    public function fake(MessagingChannel $channel): void
    {
        $this->overrides[$channel->key()] = $channel;
    }

    public function get(string $key): MessagingChannel
    {
        $config = (array) config('messaging.channels.'.$key, []);

        return $this->overrides[$key] ?? match ($key) {
            'email' => new EmailChannel($config),
            'sms' => new InfobipSmsChannel($config),
            'viber' => new ViberChannel($config),
            'telegram' => new TelegramChannel($config),
        };
    }

    /** @return list<MessagingChannel> */
    public function usable(): array
    {
        return array_values(array_filter(array_map(fn (string $key): MessagingChannel => $this->get($key), self::ORDER), static fn (MessagingChannel $c): bool => $c->isUsable()));
    }
}
