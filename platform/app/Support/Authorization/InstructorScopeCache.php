<?php

declare(strict_types=1);

namespace App\Support\Authorization;

/** Memoizacija po zahtjevu (singleton u kontejneru) da global scope ne radi upit za svaki model upit. */
final class InstructorScopeCache
{
    /** @var array<string, mixed> */
    private array $memo = [];

    public function remember(string $key, callable $resolve): mixed
    {
        if (! array_key_exists($key, $this->memo)) {
            $this->memo[$key] = $resolve();
        }

        return $this->memo[$key];
    }

    public function flush(): void
    {
        $this->memo = [];
    }
}
