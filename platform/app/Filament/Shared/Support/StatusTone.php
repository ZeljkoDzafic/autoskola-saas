<?php

declare(strict_types=1);

namespace App\Filament\Shared\Support;

use BackedEnum;

/**
 * Preslikava statusa na Filament boju značke. CSS (public/css/panels.css) boji i oblikuje značku kao saobraćajni znak:
 * success = krug sa kvačicom, info = krug sa strelicom, warning = trougao, danger = osmougao, gray = prazan krug.
 * Tekst statusa uvijek ostaje uz znak, pa značenje ne zavisi samo od boje.
 */
final class StatusTone
{
    public static function color(mixed $state): string
    {
        $value = $state instanceof BackedEnum ? (string) $state->value : (is_string($state) ? $state : '');

        return match ($value) {
            'completed', 'passed', 'present', 'approved', 'active', 'paid', 'accepted', 'confirmed' => 'success',
            'scheduled', 'in_progress', 'issued', 'booked', 'trial' => 'info',
            'pending', 'pending_approval', 'waitlist', 'excused', 'overdue', 'partial', 'trialing', 'past_due', 'draft' => 'warning',
            'cancelled', 'canceled', 'failed', 'no_show', 'absent', 'rejected', 'suspended', 'void', 'retired', 'expired' => 'danger',
            default => 'gray',
        };
    }
}
