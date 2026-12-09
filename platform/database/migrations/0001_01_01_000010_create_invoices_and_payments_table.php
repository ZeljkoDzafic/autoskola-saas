<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db/schema.sql sekcija 10 "Racuni i uplate".
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE invoices (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              student_id uuid NOT NULL REFERENCES students(id),
              invoice_number text NOT NULL,
              invoice_status text NOT NULL DEFAULT 'draft'
                CHECK (invoice_status IN ('draft','issued','paid','overdue','cancelled')),
              issued_on timestamptz NOT NULL DEFAULT now(),
              due_on timestamptz,
              amount numeric(12,2) NOT NULL DEFAULT 0,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");

        DB::statement("
            CREATE TABLE payments (
              id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              organization_id uuid NOT NULL REFERENCES organizations(id),
              invoice_id uuid NOT NULL REFERENCES invoices(id),
              payment_status text NOT NULL DEFAULT 'pending'
                CHECK (payment_status IN ('pending','paid','failed','refunded')),
              amount numeric(12,2) NOT NULL DEFAULT 0,
              paid_on timestamptz NOT NULL DEFAULT now(),
              reference text,
              created_at timestamptz NOT NULL DEFAULT now()
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
