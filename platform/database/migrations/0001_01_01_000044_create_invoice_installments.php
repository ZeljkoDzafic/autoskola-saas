<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Plan placanja na rate. Rate su obaveze sa rokom; placenost se izvodi iz potvrdjenih uplata na
// fakturi (redom od prve rate), pa nema zasebnog knjizenja uplata po rati.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_org_id_unique UNIQUE (organization_id, id)');

        Schema::create('invoice_installments', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('organization_id')->constrained();
            $table->uuid('invoice_id');
            $table->unsignedSmallInteger('position');
            $table->date('due_on');
            $table->decimal('amount', 12, 2);
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['invoice_id', 'position']);
            $table->foreign(['organization_id', 'invoice_id'])->references(['organization_id', 'id'])->on('invoices')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE invoice_installments ADD CONSTRAINT invoice_installments_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE invoice_installments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE invoice_installments FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY invoice_installments_tenant_isolation ON invoice_installments
            USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
            WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_installments');
        DB::statement('ALTER TABLE invoices DROP CONSTRAINT IF EXISTS invoices_org_id_unique');
    }
};
