<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Verzionisanje kataloga simulatora: `simulator_scenarios` drzi TRENUTNO izdanje scenarija (i dalje jedan red po skoli i kljucu, na njega pokazuju dodjele i sesije),
// a ova tabela drzi starija izdanja (scenarij + pravila bodovanja) koja stari klijenti jos salju. Sesija stare verzije se provjerava i boduje po pravilima te verzije,
// a ne po trenutnim; verzija koja ne postoji ni u jednoj tabeli ostaje `version_mismatch`.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement('CREATE TABLE simulator_scenario_versions (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            scenario_id uuid NOT NULL REFERENCES simulator_scenarios(id) ON DELETE CASCADE,
            scenario_key varchar(80) NOT NULL,
            scenario_version varchar(20) NOT NULL,
            ruleset_key varchar(80) NOT NULL,
            ruleset_version varchar(20) NOT NULL,
            ruleset_official boolean NOT NULL DEFAULT false,
            fail_at_points integer NOT NULL CHECK (fail_at_points > 0),
            violation_rules jsonb NOT NULL DEFAULT \'{}\',
            retired_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, scenario_key, scenario_version, ruleset_key, ruleset_version)
        )');
        DB::statement('CREATE INDEX simulator_scenario_versions_scenario ON simulator_scenario_versions (organization_id, scenario_id)');
        DB::statement('ALTER TABLE simulator_scenario_versions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE simulator_scenario_versions FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY simulator_scenario_versions_tenant_isolation ON simulator_scenario_versions USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS simulator_scenario_versions');
    }
};
