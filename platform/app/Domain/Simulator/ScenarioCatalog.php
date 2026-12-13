<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Models\SimulatorScenario;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;

/**
 * Katalog scenarija skole. Skola dobija kopiju pocetnog kataloga (config/simulator.php, ogledalo shared/scenarios iz repoa simulatora)
 * pri prvoj upotrebi; dalje je mijenja sama. Pravila (ruleset) su dio scenarija: verzija, prag i tipovi prekrsaja.
 */
final class ScenarioCatalog
{
    public function __construct(private readonly TenantContext $tenant) {}

    /** Dodaje scenarije koji u skoli jos ne postoje (po kljucu); postojece ne mijenja. */
    public function ensureDefaults(): void
    {
        $organizationId = (string) $this->tenant->id();
        $existing = SimulatorScenario::query()->where('organization_id', $organizationId)->pluck('key')->all();
        /** @var list<array<string, mixed>> $defaults */
        $defaults = config()->array('simulator.default_scenarios', []);
        foreach ($defaults as $scenario) {
            if (is_string($scenario['key'] ?? null) && ! in_array($scenario['key'], $existing, true)) {
                SimulatorScenario::create(['organization_id' => $organizationId, 'is_active' => true] + $scenario);
            }
        }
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
