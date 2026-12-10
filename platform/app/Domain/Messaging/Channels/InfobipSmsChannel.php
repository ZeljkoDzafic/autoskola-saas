<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\Exceptions\ChannelDeliveryFailed;

/**
 * SMS preko Infobip API-ja (`POST {base_url}/sms/2/text/advanced`, `Authorization: App {key}`).
 * base_url je specifican za racun; alfanumericki sender mora biti registrovan kod operatera.
 * Infobip je treci procesor (potreban DPA) - ne ukljucivati bez ugovora.
 */
final class InfobipSmsChannel extends HttpChannel
{
    public function key(): string
    {
        return 'sms';
    }

    protected function required(): array
    {
        return ['api_key', 'base_url', 'sender'];
    }

    public function send(string $recipient, string $text): string
    {
        $response = $this->guard(fn () => $this->http()->withHeaders(['Authorization' => 'App '.$this->config['api_key']])
            ->post(rtrim((string) $this->config['base_url'], '/').'/sms/2/text/advanced', [
                'messages' => [['destinations' => [['to' => $recipient]], 'from' => $this->config['sender'], 'text' => $text]],
            ]));

        $group = $response->json('messages.0.status.groupId');
        if (is_int($group) && in_array($group, [2, 4, 5], true)) {
            throw ChannelDeliveryFailed::for('sms', 'group_'.$group);
        }

        return (string) ($response->json('messages.0.messageId') ?? 'sms-accepted');
    }
}
