<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\Exceptions\ChannelDeliveryFailed;

/** Telegram Bot API. `chat_id` nastaje tek kad polaznik sam posalje /start botu (opt-in); ne moze se izvesti iz telefona. */
final class TelegramChannel extends HttpChannel
{
    public function key(): string
    {
        return 'telegram';
    }

    protected function required(): array
    {
        return ['bot_token', 'base_url'];
    }

    public function send(string $recipient, string $text): string
    {
        $response = $this->guard(fn () => $this->http()->post(
            rtrim((string) $this->config['base_url'], '/').'/bot'.$this->config['bot_token'].'/sendMessage',
            ['chat_id' => $recipient, 'text' => $text],
        ));

        if ($response->json('ok') !== true) {
            throw ChannelDeliveryFailed::for('telegram', 'rejected');
        }

        return (string) ($response->json('result.message_id') ?? 'telegram-accepted');
    }
}
