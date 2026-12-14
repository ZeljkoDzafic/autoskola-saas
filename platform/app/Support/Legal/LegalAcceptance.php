<?php

declare(strict_types=1);

namespace App\Support\Legal;

use Illuminate\Support\Facades\DB;

/** Upisuje pristanak na uslove korištenja i politiku privatnosti (verzija paketa dokumenata + vrijeme), docs/LEGAL.md. */
final class LegalAcceptance
{
    public static function record(string $userId, string $source): void
    {
        DB::table('legal_acceptances')->insert([
            'user_id' => $userId,
            'version' => (string) config('legal.version'),
            'documents' => json_encode(['terms', 'privacy'], JSON_THROW_ON_ERROR),
            'source' => $source,
            'accepted_at' => now(),
        ]);
    }
}
