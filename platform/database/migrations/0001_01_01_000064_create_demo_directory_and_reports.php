<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Globalne (ne-tenant) tabele, sve s FORCE RLS:
//  - demo_attempts: anonimni pokusaj javnog demo testa (token se cuva samo kao SHA-256, bez licnih podataka); veze se za nalog
//    nakon besplatne registracije/prijave; anonimni se brisu nakon 30 dana (DELETE politika);
//  - directory_profiles: javni, minimalni poslovni profil skole koja jos nije preuzela profil (nije verifikovan od skole);
//  - profile_claims / profile_removal_requests: zahtjev za preuzimanje, odnosno uklanjanje/ispravku (obradjuje platforma);
//  - content_reports: javna prijava sadrzaja (autorska prava / ispravka).
// Politike: javno se moze samo ono sto forma dozvoljava (INSERT pending, uklanjanje profila); sve ostalo je iza
// `autoskola.platform_operations = 'enabled'` (isti obrazac kao platform_announcements).
return new class extends Migration
{
    private const string PLATFORM = "current_setting('autoskola.platform_operations', true) = 'enabled'";

    public function up(): void
    {
        DB::statement('ALTER TABLE users ADD COLUMN marketing_opt_in_at timestamptz');

        DB::statement("CREATE TABLE demo_attempts (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            token_hash char(64) NOT NULL UNIQUE,
            answers jsonb NOT NULL DEFAULT '{}',
            score smallint,
            total smallint,
            user_id uuid REFERENCES users(id) ON DELETE CASCADE,
            completed_at timestamptz,
            linked_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX demo_attempts_prune ON demo_attempts (created_at) WHERE user_id IS NULL');
        $this->force('demo_attempts');
        DB::statement('CREATE POLICY demo_attempts_public_rw ON demo_attempts FOR SELECT USING (true)');
        DB::statement('CREATE POLICY demo_attempts_public_insert ON demo_attempts FOR INSERT WITH CHECK (user_id IS NULL AND completed_at IS NULL)');
        DB::statement('CREATE POLICY demo_attempts_public_update ON demo_attempts FOR UPDATE USING (true) WITH CHECK (true)');
        DB::statement('CREATE POLICY demo_attempts_prune ON demo_attempts FOR DELETE USING ('.self::PLATFORM." OR (user_id IS NULL AND created_at < now() - interval '30 days'))");

        DB::statement("CREATE TABLE directory_profiles (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            name varchar(160) NOT NULL,
            city varchar(80) NOT NULL,
            municipality varchar(80),
            entity varchar(40),
            canton varchar(80),
            address varchar(200),
            phone varchar(40),
            email varchar(160),
            website varchar(200),
            categories text[] NOT NULL DEFAULT '{}',
            status varchar(10) NOT NULL DEFAULT 'published' CHECK (status IN ('published', 'removed')),
            claimed_organization_id uuid REFERENCES organizations(id),
            verified_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now(),
            updated_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (name, city)
        )");
        DB::statement('CREATE INDEX directory_profiles_city ON directory_profiles (lower(city)) WHERE status = \'published\' AND claimed_organization_id IS NULL');
        $this->force('directory_profiles');
        DB::statement("CREATE POLICY directory_profiles_public_read ON directory_profiles FOR SELECT USING (status = 'published' AND claimed_organization_id IS NULL)");
        // Svako ko trazi uklanjanje ga dobija bez prepreka, ali samo za jedan profil u jednoj transakciji: aplikacija postavlja
        // `autoskola.profile_removal` na id tog profila. (UPDATE trazi i SELECT politiku za novi red, pa je potrebna i SELECT politika za taj id.)
        DB::statement("CREATE POLICY directory_profiles_removal_select ON directory_profiles FOR SELECT USING (id::text = NULLIF(current_setting('autoskola.profile_removal', true), ''))");
        DB::statement("CREATE POLICY directory_profiles_public_removal ON directory_profiles FOR UPDATE
            USING (status = 'published' AND claimed_organization_id IS NULL AND id::text = NULLIF(current_setting('autoskola.profile_removal', true), ''))
            WITH CHECK (status = 'removed' AND id::text = NULLIF(current_setting('autoskola.profile_removal', true), ''))");
        DB::statement('CREATE POLICY directory_profiles_platform ON directory_profiles USING ('.self::PLATFORM.') WITH CHECK ('.self::PLATFORM.')');

        DB::statement("CREATE TABLE profile_claims (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            profile_id uuid NOT NULL REFERENCES directory_profiles(id) ON DELETE CASCADE,
            contact_name varchar(120) NOT NULL,
            contact_email varchar(160) NOT NULL,
            contact_phone varchar(40),
            proof text NOT NULL CHECK (char_length(proof) BETWEEN 10 AND 2000),
            status varchar(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
            organization_id uuid REFERENCES organizations(id),
            decided_by uuid REFERENCES users(id),
            decided_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX profile_claims_status ON profile_claims (status, created_at)');
        $this->force('profile_claims');
        DB::statement("CREATE POLICY profile_claims_public_insert ON profile_claims FOR INSERT WITH CHECK (status = 'pending' AND organization_id IS NULL)");
        DB::statement('CREATE POLICY profile_claims_platform ON profile_claims USING ('.self::PLATFORM.') WITH CHECK ('.self::PLATFORM.')');

        DB::statement("CREATE TABLE profile_removal_requests (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            profile_id uuid NOT NULL REFERENCES directory_profiles(id) ON DELETE CASCADE,
            kind varchar(12) NOT NULL CHECK (kind IN ('removal', 'correction')),
            contact_email varchar(160),
            message text CHECK (message IS NULL OR char_length(message) <= 2000),
            status varchar(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'done')),
            handled_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        $this->force('profile_removal_requests');
        DB::statement("CREATE POLICY profile_removal_requests_public_insert ON profile_removal_requests FOR INSERT WITH CHECK (status = 'pending')");
        DB::statement('CREATE POLICY profile_removal_requests_platform ON profile_removal_requests USING ('.self::PLATFORM.') WITH CHECK ('.self::PLATFORM.')');

        DB::statement("CREATE TABLE content_reports (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            kind varchar(12) NOT NULL CHECK (kind IN ('copyright', 'correction', 'other')),
            reference text NOT NULL CHECK (char_length(reference) BETWEEN 3 AND 500),
            message text NOT NULL CHECK (char_length(message) BETWEEN 10 AND 4000),
            contact_email varchar(160) NOT NULL,
            status varchar(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'done')),
            handled_at timestamptz,
            created_at timestamptz NOT NULL DEFAULT now()
        )");
        $this->force('content_reports');
        DB::statement("CREATE POLICY content_reports_public_insert ON content_reports FOR INSERT WITH CHECK (status = 'pending')");
        DB::statement('CREATE POLICY content_reports_platform ON content_reports USING ('.self::PLATFORM.') WITH CHECK ('.self::PLATFORM.')');
    }

    public function down(): void
    {
        foreach (['content_reports', 'profile_removal_requests', 'profile_claims', 'directory_profiles', 'demo_attempts'] as $table) {
            DB::statement("DROP TABLE IF EXISTS {$table}");
        }
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS marketing_opt_in_at');
    }

    private function force(string $table): void
    {
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
    }
};
