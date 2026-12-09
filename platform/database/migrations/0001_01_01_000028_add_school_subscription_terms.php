<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('subscription_plan', 100)->nullable();
            $table->string('subscription_status', 20)->default('unconfigured');
            $table->decimal('subscription_amount', 10, 2)->nullable();
            $table->char('subscription_currency', 3)->nullable();
            $table->date('subscription_period_ends_on')->nullable();
        });

        DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_subscription_status_check CHECK (subscription_status IN ('unconfigured', 'trial', 'active', 'past_due', 'cancelled'))");
        DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_subscription_price_check CHECK (
            (subscription_amount IS NULL AND subscription_currency IS NULL)
            OR (subscription_amount IS NOT NULL AND subscription_amount >= 0 AND subscription_currency IS NOT NULL AND subscription_currency IN ('BAM', 'RSD', 'EUR', 'MKD'))
        )");
    }

    public function down(): void
    {
        Schema::table('organizations', fn (Blueprint $table) => $table->dropColumn([
            'subscription_plan', 'subscription_status', 'subscription_amount', 'subscription_currency', 'subscription_period_ends_on',
        ]));
    }
};
