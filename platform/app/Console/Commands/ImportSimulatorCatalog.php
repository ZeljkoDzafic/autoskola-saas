<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Simulator\CatalogImporter;
use App\Domain\Simulator\CatalogSource;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class ImportSimulatorCatalog extends Command
{
    protected $signature = 'simulator:catalog-import {shared : Putanja do shared/ direktorija repoa simulatora} {--commit= : Commit repoa simulatora (zadano: git rev-parse HEAD u tom repou)} {--repo=ZeljkoDzafic/autoskola-simulator : Naziv izvornog repoa za manifest}';

    protected $description = 'Kopira scenarije i pravila iz repoa simulatora u seed katalog (database/simulator-catalog) i pise manifest sa kontrolnim zbirovima';

    public function handle(CatalogImporter $importer, CatalogSource $source): int
    {
        $shared = (string) $this->argument('shared');
        $commit = (string) $this->option('commit');
        if ($commit === '') {
            $commit = trim((string) shell_exec('git -C '.escapeshellarg($shared).' rev-parse HEAD 2>/dev/null'));
        }
        if (preg_match('/^[0-9a-f]{7,40}$/', $commit) !== 1) {
            $this->error('Navedi --commit (SHA repoa simulatora).');

            return self::FAILURE;
        }

        try {
            $result = $importer->import($shared, $source->path(), (string) $this->option('repo'), $commit);
            // Odmah validira ono sto je upisano.
            $count = array_sum(array_map('count', (new CatalogSource($source->path()))->releases()));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Kopirano fajlova: {$result['files']}; izdanja scenarija: {$count}. Izvor: {$commit}.");

        return self::SUCCESS;
    }
}
