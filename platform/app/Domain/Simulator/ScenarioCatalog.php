<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Models\SimulatorScenario;
use App\Models\SimulatorScenarioVersion;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;

/**
 * Katalog scenarija skole. Skola dobija kopiju kataloga iz seeda (`database/simulator-catalog`, kopija shared/ iz repoa simulatora; vidi CatalogSource)
 * pri prvoj upotrebi. Pravila (ruleset) su dio scenarija: verzija, prag i tipovi prekrsaja.
 *
 * Verzionisanje: `simulator_scenarios` drzi trenutno izdanje, `simulator_scenario_versions` starija izdanja koja stari klijenti jos salju.
 * Nova verzija iz seeda zamjenjuje trenutni red samo ako je on poznato (starije) izdanje iz seeda; red sa nepoznatom verzijom (skolska izmjena) se ne dira.
 */
final class ScenarioCatalog
{
    public function __construct(private readonly TenantContext $tenant, private readonly CatalogSource $source) {}

    /** Dodaje scenarije koji u skoli jos ne postoje, podize poznata starija izdanja na trenutno i upisuje starija izdanja kao prihvatljiva. */
    public function ensureDefaults(): void
    {
        $organizationId = (string) $this->tenant->id();
        /** @var Collection<string, SimulatorScenario> $existing */
        $existing = SimulatorScenario::query()->where('organization_id', $organizationId)->get()->keyBy('key');
        $versions = SimulatorScenarioVersion::query()->where('organization_id', $organizationId)->get(['scenario_key', 'scenario_version', 'ruleset_key', 'ruleset_version']);
        $known = [];
        foreach ($versions as $v) {
            $known[$v->scenario_key.'|'.$v->scenario_version.'|'.$v->ruleset_key.'|'.$v->ruleset_version] = true;
        }

        foreach ($this->source->releases() as $key => $releases) {
            $current = $releases[0];
            $row = $existing->get($key);
            if (! $row instanceof SimulatorScenario) {
                $row = SimulatorScenario::create(['organization_id' => $organizationId, 'is_active' => true] + $this->columns($current));
            } elseif (($row->version !== $current['version'] || $row->ruleset_version !== $current['ruleset_version']) && $this->source->find($key, $row->version, $row->ruleset_version) !== null) {
                $this->retire($row, $known);
                $row->update($this->columns($current));
            }

            if ($row->version !== $current['version'] || $row->ruleset_version !== $current['ruleset_version']) {
                continue; // skolska izmjena: ne dira se, a ni starija izdanja se ne vezuju uz nju
            }
            foreach (array_slice($releases, 1) as $old) {
                $id = $key.'|'.$old['version'].'|'.$old['ruleset_key'].'|'.$old['ruleset_version'];
                if (! isset($known[$id])) {
                    SimulatorScenarioVersion::create(['organization_id' => $organizationId, 'scenario_id' => $row->id] + $this->versionColumns($old));
                    $known[$id] = true;
                }
            }
        }
    }

    /** @param array<string, true> $known */
    private function retire(SimulatorScenario $row, array &$known): void
    {
        $id = $row->key.'|'.$row->version.'|'.$row->ruleset_key.'|'.$row->ruleset_version;
        if (isset($known[$id])) {
            return;
        }
        SimulatorScenarioVersion::create([
            'organization_id' => $row->organization_id, 'scenario_id' => $row->id, 'scenario_key' => $row->key, 'scenario_version' => $row->version,
            'ruleset_key' => $row->ruleset_key, 'ruleset_version' => $row->ruleset_version, 'ruleset_official' => $row->ruleset_official,
            'fail_at_points' => $row->fail_at_points, 'violation_rules' => $row->violation_rules,
        ]);
        $known[$id] = true;
    }

    /**
     * @param  array<string, mixed>  $release
     * @return array<string, mixed>
     */
    private function columns(array $release): array
    {
        return array_intersect_key($release, array_flip(['key', 'version', 'title', 'category', 'difficulty', 'description', 'ruleset_key', 'ruleset_version', 'ruleset_official', 'fail_at_points', 'violation_rules']));
    }

    /**
     * @param  array<string, mixed>  $release
     * @return array<string, mixed>
     */
    private function versionColumns(array $release): array
    {
        return ['scenario_key' => $release['key'], 'scenario_version' => $release['version']] + array_intersect_key($release, array_flip(['ruleset_key', 'ruleset_version', 'ruleset_official', 'fail_at_points', 'violation_rules']));
    }

    /**
     * Pravila za (scenarij, verzija scenarija, id i verzija pravila) koju je klijent poslao: trenutno izdanje ili starije prihvatljivo izdanje; inace null.
     *
     * @return array{scenario_version: string, ruleset_key: string, ruleset_version: string, fail_at_points: int, violation_rules: array<string, array{points: int, critical: bool, lesson?: string}>}|null
     */
    public function rulesFor(SimulatorScenario $scenario, string $version, string $rulesetKey, string $rulesetVersion): ?array
    {
        if ($scenario->version === $version && $scenario->ruleset_key === $rulesetKey && $scenario->ruleset_version === $rulesetVersion) {
            return ['scenario_version' => $scenario->version, 'ruleset_key' => $scenario->ruleset_key, 'ruleset_version' => $scenario->ruleset_version, 'fail_at_points' => $scenario->fail_at_points, 'violation_rules' => $scenario->violation_rules];
        }
        $old = SimulatorScenarioVersion::query()->where('organization_id', $scenario->organization_id)->where('scenario_id', $scenario->id)
            ->where('scenario_version', $version)->where('ruleset_key', $rulesetKey)->where('ruleset_version', $rulesetVersion)->first();

        return $old === null ? null : ['scenario_version' => $old->scenario_version, 'ruleset_key' => $old->ruleset_key, 'ruleset_version' => $old->ruleset_version, 'fail_at_points' => $old->fail_at_points, 'violation_rules' => $old->violation_rules];
    }

    /** @return Collection<int, SimulatorScenario> */
    public function active(): Collection
    {
        $this->ensureDefaults();

        return SimulatorScenario::query()->where('organization_id', (string) $this->tenant->id())->where('is_active', true)->orderBy('category')->orderBy('title')->get();
    }

    public function find(string $key): ?SimulatorScenario
    {
        $this->ensureDefaults();

        return SimulatorScenario::query()->where('organization_id', (string) $this->tenant->id())->where('key', $key)->where('is_active', true)->first();
    }

    /**
     * Zapis scenarija i pravila za klijenta simulatora (contracts/vozacka-api.v1: Scenario + Ruleset).
     *
     * @return array<string, mixed>
     */
    public static function payload(SimulatorScenario $scenario): array
    {
        return [
            'scenario' => ['id' => $scenario->key, 'version' => $scenario->version, 'title' => $scenario->title, 'category' => $scenario->category, 'difficulty' => $scenario->difficulty],
            'ruleset' => [
                'id' => $scenario->ruleset_key, 'version' => $scenario->ruleset_version, 'official' => $scenario->ruleset_official,
                'failAtPoints' => $scenario->fail_at_points,
                // Ugovor v1 nosi samo bodove i kriticnost; veza prekrsaja sa temom ucenja (`lesson`) ostaje na strani Vozacke.
                'violations' => (object) array_map(static fn (array $rule): array => ['points' => $rule['points'], 'critical' => $rule['critical']], $scenario->violation_rules),
            ],
        ];
    }
}
