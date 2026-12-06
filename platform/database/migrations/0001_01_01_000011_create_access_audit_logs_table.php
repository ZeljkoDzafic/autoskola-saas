<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 11 "Audit log (append-only, particionisan)".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE access_audit_logs (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              actor_user_id uuid REFERENCES users(id),
              acting_organization_id uuid REFERENCES organizations(id),
              action text NOT NULL,
              resource_type text NOT NULL,
              resource_id uuid,
              result text NOT NULL DEFAULT 'ok',
              context jsonb NOT NULL DEFAULT '{}',
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");

        DB::statement("
            CREATE INDEX idx_access_audit_logs_org_created
              ON access_audit_logs (acting_organization_id, created_at)
        ");
        DB::statement("
            CREATE INDEX idx_access_audit_logs_action
              ON access_audit_logs (action)
        ");

        // Append-only: zabrana UPDATE i DELETE na nivou baze.
        DB::statement("
            CREATE OR REPLACE FUNCTION block_audit_mutation()
            RETURNS event_trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
              RAISE EXCEPTION 'access_audit_logs je append-only: UPDATE/DELETE nije dozvoljen';
            END;
            $$
        ");
        DB::statement("
            DROP TRIGGER IF EXISTS block_audit_update_trigger ON access_audit_logs;
            CREATE CONSTRAINT TRIGGER block_audit_update_trigger
              AFTER UPDATE OR DELETE ON access_audit_logs
              NOT DEFERRABLE
              EXECUTE FUNCTION block_audit_mutation()
        ");
    }

    public function down(): void
    {
        DB::statement("DROP TRIGGER IF EXISTS block_audit_update_trigger ON access_audit_logs");
        DB::statement("DROP FUNCTION IF EXISTS block_audit_mutation()");
        Schema::dropIfExists('access_audit_logs');
    }
};
