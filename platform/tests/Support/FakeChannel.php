<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Messaging\MessagingChannel;

final class FakeChannel implements MessagingChannel
{
    /** @var list<array{0: string, 1: string}> */
    public array $sent = [];

    public function __construct(private readonly string $key = 'telegram', private readonly bool $usable = true, private readonly bool $fail = false) {}

    public function key(): string
    {
        return $this->key;
    }

    public function isUsable(): bool
    {
        return $this->usable;
    }

    public function send(string $recipient, string $text): string
    {
        if ($this->fail) {
            throw new \RuntimeException('boom');
        }
        $this->sent[] = [$recipient, $text];

        return 'fake-'.count($this->sent);
    }
}
