<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Training\DemoTest;
use Illuminate\Console\Command;

final class PruneDemoAttempts extends Command
{
    protected $signature = 'demo:prune {--stats : Samo ispisi konverziju demo testa (zadnjih 30 dana)}';

    protected $description = 'Brise anonimne demo pokusaje starije od 30 dana; --stats ispisuje konverziju';

    public function handle(DemoTest $demo): int
    {
        if ($this->option('stats')) {
            $c = $demo->conversion();
            $this->info(sprintf('Zavrseni demo testovi: %d; vezani za nalog: %d (od toga nove registracije: %d).', $c['completed'], $c['linked'], $c['registered']));

            return self::SUCCESS;
        }
        $this->info('Obrisano anonimnih pokusaja: '.$demo->prune());

        return self::SUCCESS;
    }
}
