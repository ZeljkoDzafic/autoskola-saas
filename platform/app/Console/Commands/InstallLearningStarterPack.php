<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Learning\StarterPack;
use Illuminate\Console\Command;

final class InstallLearningStarterPack extends Command
{
    protected $signature = 'learning:install-starter-pack {--file= : Putanja do paketa (zadano: database/seeders/data/learning)}';

    protected $description = 'Ucitava pocetni paket tema za ucenje kao nacrt (ceka strucni pregled); nikad ne objavljuje.';

    public function handle(StarterPack $pack): int
    {
        $file = $this->option('file');
        $stats = $pack->install(is_string($file) && $file !== '' ? $file : null);
        $this->info(sprintf('Kursevi: %d, poglavlja: %d, teme: %d novih, %d osvjezenih, %d zadrzanih (odobrene/objavljene).', $stats['courses'], $stats['chapters'], $stats['lessons_created'], $stats['lessons_updated'], $stats['lessons_kept']));
        $this->warn('Sve teme ostaju nacrt "ceka strucni pregled" dok ih stručnjak ne odobri u panelu platforme.');

        return self::SUCCESS;
    }
}
