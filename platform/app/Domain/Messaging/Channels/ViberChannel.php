<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\Exceptions\ChannelDeliveryFailed;

/**
 * Viber Business (`POST /pa/send_message`, `X-Viber-Auth-Token`). Zahtijeva odobren Public Account / partnera;
 * `receiver` je Viber subscriber ID (iz opt-in webhooka), ne broj telefona. HTTP 200 ne znaci uspjeh: `status` mora biti 0.
 */
final class ViberChannel extends HttpChannel
{
    public function key(): string
    {
        return 'viber';
    }

    protected function required(): array
    {
        return ['auth_token', 'sender', 'base_url'];
    }

    public function send(string $recipient, string $text): string
    {
        $response = $this->guard(fn () => $this->http()->withHeaders(['X-Viber-Auth-Token' => $this->config['auth_token']])
            ->post(rtrim((string) $this->config['base_url'], '/').'/pa/send_message', [
                'receiver' => $recipient, 'type' => 'text', 'text' => $text, 'sender' => ['name' => $this->config['sender']],
            ]));

        if ($response->json('status') !== 0) {
            throw ChannelDeliveryFailed::for('viber', 'status_'.(string) $response->json('status'));
        }

        return (string) ($response->json('message_token') ?? 'viber-accepted');
    }
}
