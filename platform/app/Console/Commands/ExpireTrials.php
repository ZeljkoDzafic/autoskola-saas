<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\Plans\EntitlementService;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;

/** T-26: skolama kojima je istekao probni period status prelazi u `cancelled` (plan pada na Free, podaci ostaju). Idempotentno. */
final class ExpireTrials extends Command
{
    protected $signature = 'plans:expire-trials';

    protected $description = 'Zatvara probne periode koji su istekli (skola pada na Free plan).';

    public function handle(EntitlementService $plans, AuditLogger $audit): int
    {
        $count = $plans->expireDueTrials();
        $audit->flush();
        $this->info("Isteklih probnih perioda: {$count}");

        return self::SUCCESS;
    }
}
