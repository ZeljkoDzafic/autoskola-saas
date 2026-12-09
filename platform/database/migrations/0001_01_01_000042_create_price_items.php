<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Cjenovnik autoskole: usluge i paketi obuke (npr. "Kategorija B - upis", "Dodatni termin voznje").
// Stavka cjenovnika sluzi za brzo popunjavanje fakture; fiskalni racun nikad ne nosi njen naziv
// (vidi config/fiscalization.php, generic_item_name).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_items', function (Blueprint $table): void {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('organization_id')->constrained();
            $table->string('code', 40);
            $table->string('name', 160);
            $table->string('category', 4)->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->boolean('active')->default(true);
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['organization_id', 'code']);
        });
        DB::statement('ALTER TABLE price_items ADD CONSTRAINT price_items_amount_check CHECK (amount >= 0)');
        DB::statement('ALTER TABLE price_items ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE price_items FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY price_items_tenant_isolation ON price_items
            USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
            WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)");
    }

    public function down(): void
    {
        Schema::dropIfExists('price_items');
    }
};
