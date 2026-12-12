<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use RuntimeException;

/** Prijelaz statusa nije dozvoljen; poruka je vec lokalizovan razlog za prikaz osoblju. */
final class ContentTransitionException extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self((string) __('learning.workflow.error.'.$reason));
    }
}
