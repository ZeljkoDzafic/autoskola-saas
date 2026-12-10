<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Privacy\AccountRequests;
use Illuminate\Console\Command;

/** B1: anonimizuje naloge polaznika kojima je istekao grace period brisanja. Idempotentno. */
final class ProcessAccountErasures extends Command
{
    protected $signature = 'accounts:process-erasures';

    protected $description = 'Anonimizuje naloge polaznika kojima je istekao rok za opoziv brisanja.';

    public function handle(AccountRequests $requests): int
    {
        $this->info('Anonimizovano naloga: '.$requests->processDue());

        return self::SUCCESS;
    }
}
