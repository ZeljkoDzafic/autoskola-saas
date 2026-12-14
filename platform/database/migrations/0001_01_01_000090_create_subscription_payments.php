<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Interni model uplate pretplate skole koji ne zavisi od provajdera (manual | monri | stripe) + evidencija obradjenih
 * webhook dogadjaja (idempotencija po (driver, event_id)). Vidi docs/PAYMENTS.md.
 * RLS: skola vidi samo svoje; platforma (webhook, admin, podsjetnik) kroz `autoskola.platform_operations`.
 */
return new class extends Migration
{
    private const string SCOPE = "current_setting('autoskola.platform_operations', true) = 'enabled' OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE subscription_payments (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            plan_code varchar(100) NOT NULL,
            period_months smallint NOT NULL DEFAULT 1 CHECK (period_months BETWEEN 1 AND 24),
            driver varchar(16) NOT NULL,
            status varchar(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'failed', 'cancelled', 'refunded')),
            amount_minor bigint NOT NULL CHECK (amount_minor > 0),
            currency char(3) NOT NULL,
            reference_number varchar(40) NOT NULL UNIQUE,
            provider_reference varchar(120),
            due_on date,
            paid_at timestamptz,
            confirmed_by_user_id uuid REFERENCES users(id) ON DELETE SET NULL,
            confirmation_note text,
            last_reminded_at timestamptz,
            refunded_amount_minor bigint NOT NULL DEFAULT 0 CHECK (refunded_amount_minor >= 0),
            created_by_user_id uuid REFERENCES users(id) ON DELETE SET NULL,
            created_at timestamptz NOT NULL DEFAULT now(),
            updated_at timestamptz NOT NULL DEFAULT now()
        )");
        DB::statement('CREATE INDEX subscription_payments_org ON subscription_payments (organization_id, status)');
        DB::statement('CREATE INDEX subscription_payments_due ON subscription_payments (driver, status, due_on)');
        // Najvise jedan otvoren nalog po skoli: ponovni zahtjev vraca postojeci.
        DB::statement("CREATE UNIQUE INDEX subscription_payments_one_pending ON subscription_payments (organization_id) WHERE status = 'pending'");
        DB::statement('ALTER TABLE subscription_payments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscription_payments FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY subscription_payments_scope ON subscription_payments USING ('.self::SCOPE.') WITH CHECK ('.self::SCOPE.')');

        // Bez organization_id (webhook stize prije kontekstu); nema osjetljivih podataka, samo id dogadjaja i ishod.
        DB::statement('CREATE TABLE payment_webhook_events (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            driver varchar(16) NOT NULL,
            event_id varchar(120) NOT NULL,
            payment_id uuid,
            outcome varchar(24) NOT NULL,
            received_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (driver, event_id)
        )');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS payment_webhook_events');
        DB::statement('DROP TABLE IF EXISTS subscription_payments');
    }
};
