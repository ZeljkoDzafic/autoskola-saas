<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Simulator\BuildPublisher;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class PublishSimulatorBuild extends Command
{
    protected $signature = 'simulator:publish-build {path? : Zip artefakt ili direktorij builda (dist)} {--sha256= : SHA-256 zip-a (ili <zip>.sha256 pored njega)} {--allow-legacy : Dozvoli build sa starijim izdanjem scenarija/pravila} {--force : Zamijeni vec objavljenu verziju} {--rollback : Vrati pokazivac na prethodnu verziju}';

    protected $description = 'Objavljuje build web simulatora u public/simulator/<verzija>/ (verifikuje SHA-256 i manifest) i prebacuje pokazivac current';

    public function handle(BuildPublisher $publisher): int
    {
        try {
            if ($this->option('rollback')) {
                $this->info('Pokazivac current: '.$publisher->rollback());

                return self::SUCCESS;
            }
            $path = $this->argument('path');
            if (! is_string($path) || $path === '') {
                $this->error('Navedi putanju do zip-a ili direktorija builda.');

                return self::FAILURE;
            }
            $sha = $this->option('sha256');
            $out = $publisher->publish($path, is_string($sha) && $sha !== '' ? $sha : null, (bool) $this->option('allow-legacy'), (bool) $this->option('force'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Objavljeno: {$out['version']} ({$out['files']} fajlova). Prethodna: ".($out['previous'] ?? 'nema').($out['removed'] !== [] ? '. Uklonjeno: '.implode(', ', $out['removed']) : '').'.');

        return self::SUCCESS;
    }
}
