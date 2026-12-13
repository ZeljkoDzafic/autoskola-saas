<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Simulator\CatalogSource;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\Organization;
use App\Support\Cast;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Ucitava katalog simulatora (scenariji + ruleset iz seeda) u kataloge skola: nove scenarije dodaje, poznata starija izdanja podize na trenutno
 * (staro ostaje prihvatljivo za sesije starih klijenata). Bez ovoga katalog se ionako dopunjuje pri prvoj upotrebi skole; komanda je za produkciju
 * (nakon izdanja simulatora) da server ne odbija sesije novih klijenata (`version_mismatch`, `unknown_type`) dok skola ne otvori simulator.
 */
final class LoadSimulatorCatalog extends Command
{
    protected $signature = 'simulator:catalog-load {--organization= : ID autoskole (zadano: sve aktivne)} {--dry-run : Samo validira seed i ispisuje izdanja}';

    protected $description = 'Validira seed katalog simulatora (scenariji + ruleset) i ucitava ga u kataloge skola';

    public function handle(CatalogSource $source, TenantContext $tenant, SetsPostgresTenantVariable $postgres): int
    {
        try {
            $releases = $source->releases();
            $manifest = $source->manifest();
        } catch (InvalidArgumentException|\JsonException $e) {
            $this->error('Seed katalog nije ispravan: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->line(sprintf('Izvor: %s @ %s', Cast::str($manifest['source']['repo'] ?? '?'), Cast::str($manifest['source']['commit'] ?? '?')));
        foreach ($releases as $key => $list) {
            $this->line(sprintf('  %s: %s', $key, implode(', ', array_map(static fn (array $r): string => $r['version'].' / '.$r['ruleset_key'].'@'.$r['ruleset_version'].' ('.count($r['violation_rules']).' tipova, prag '.$r['fail_at_points'].')', $list))));
        }
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $only = $this->option('organization');
        $query = Organization::query()->where('status', 'active')->select(['id']);
        if (is_string($only) && $only !== '') {
            $query->whereKey($only);
        }
        $done = 0;
        $failed = false;
        foreach ($query->lazyById() as $organization) {
            try {
                $tenant->runFor($organization->id, fn () => DB::transaction(function () use ($organization, $postgres): void {
                    $postgres->set($organization->id);
                    app(ScenarioCatalog::class)->ensureDefaults();
                }));
                $done++;
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }
        $this->info("Skola sa ucitanim katalogom: {$done}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
