<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\Exceptions\ChannelDeliveryFailed;
use App\Domain\Messaging\Exceptions\ChannelNotConfigured;
use App\Domain\Messaging\MessagingChannel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

abstract class HttpChannel implements MessagingChannel
{
    /** @param array<string, mixed> $config */
    public function __construct(protected readonly array $config) {}

    /** @return list<string> kljucevi konfiguracije koji moraju biti neprazni */
    abstract protected function required(): array;

    public function isUsable(): bool
    {
        if (($this->config['enabled'] ?? false) !== true) {
            return false;
        }
        foreach ($this->required() as $key) {
            if (! is_string($this->config[$key] ?? null) || trim($this->config[$key]) === '') {
                return false;
            }
        }

        return true;
    }

    protected function guard(callable $request): Response
    {
        if (! $this->isUsable()) {
            throw ChannelNotConfigured::for($this->key());
        }
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw ChannelDeliveryFailed::for($this->key(), 'transport');
        }
        if ($response->failed()) {
            throw ChannelDeliveryFailed::for($this->key(), 'http_'.$response->status());
        }

        return $response;
    }

    protected function http(): PendingRequest
    {
        return Http::asJson()->timeout(10);
    }
}
