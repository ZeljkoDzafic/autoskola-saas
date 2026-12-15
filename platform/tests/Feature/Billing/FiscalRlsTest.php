<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Models\FiscalItemCode;
use App\Models\FiscalOutbox;
use App\Models\FiscalReceipt;
use App\Models\FiscalSetting;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Student;
use App\Support\Fiscal\FiscalKind;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

/**
 * Fiskalne tabele: RLS ukljucen + politika po skoli; pod ulogom bez BYPASSRLS skola A ne vidi, ne mijenja ni ne upisuje redove skole B.
 * (psihoterapeut koristi ENABLE bez FORCE: vlasnik veze izvrsava migracije i radi preko skoli; runtime uloga je non-owner.)
 */
final class FiscalRlsTest extends DatabaseTestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function tables(): array
    {
        return [
            'fiscal_settings' => ['fiscal_settings'],
            'fiscal_outbox' => ['fiscal_outbox'],
            'fiscal_receipts' => ['fiscal_receipts'],
            'fiscal_item_codes' => ['fiscal_item_codes'],
        ];
    }

    #[DataProvider('tables')]
    public function test_rls_is_enabled_and_isolates_practices(string $table): void
    {
        $a = $this->practice();
        $b = $this->practice();
        $rowA = $this->seedRow($table, $a);
        $rowB = $this->seedRow($table, $b);

        $flags = DB::selectOne('SELECT relrowsecurity, relforcerowsecurity FROM pg_class WHERE relname = ?', [$table]);
        $this->assertTrue((bool) $flags->relrowsecurity);
        $this->assertTrue((bool) $flags->relforcerowsecurity);
        $this->assertSame(1, (int) DB::scalar('SELECT count(*) FROM pg_policies WHERE tablename = ? AND policyname = ?', [$table, 'tenant_isolation']));

        $role = 'fisc_rls_'.substr(md5(uniqid('', true)), 0, 8);
        DB::statement('CREATE ROLE '.$role.' NOSUPERUSER NOBYPASSRLS');
        DB::statement('GRANT USAGE ON SCHEMA public TO '.$role);
        DB::statement('GRANT ALL ON ALL TABLES IN SCHEMA public TO '.$role);
        DB::statement('SET LOCAL ROLE '.$role);

        DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
        $this->assertSame(0, (int) DB::scalar("SELECT count(*) FROM {$table}"), 'Bez konteksta nema redova (fail-closed).');

        DB::statement("SELECT set_config('autoskola.organization_id', ?, true)", [$a->id]);
        $this->assertSame([$rowA], array_column(DB::select("SELECT id FROM {$table}"), 'id'));
        $this->assertSame(0, DB::delete("DELETE FROM {$table} WHERE id = ?", [$rowB]), 'Tudji red se ne moze obrisati.');
        $this->assertSame(0, DB::update("UPDATE {$table} SET organization_id = organization_id WHERE id = ?", [$rowB]), 'Tudji red se ne moze mijenjati.');

        // Upis u tudju praksu je zabranjen (WITH CHECK).
        $this->expectException(QueryException::class);
        $this->seedRaw($table, $b->id, $b);
    }

    private function practice(): Organization
    {
        return Organization::factory()->create(['country_code' => 'BA', 'subdivision_code' => 'BA-SRP']);
    }

    private function seedRow(string $table, Organization $organization): string
    {
        return $this->seedRaw($table, $organization->id, $organization);
    }

    private function seedRaw(string $table, string $organizationId, Organization $organization): string
    {
        $student = Student::factory()->create(['organization_id' => $organization->id]);
        $invoice = Invoice::create([
            'organization_id' => $organization->id, 'student_id' => $student->id, 'invoice_number' => 'R-'.Str::upper(Str::random(8)),
            'invoice_status' => 'issued', 'amount' => '10.00', 'currency' => 'BAM',
        ]);

        return match ($table) {
            'fiscal_settings' => FiscalSetting::withoutTenantScope()->create(['organization_id' => $organizationId])->id,
            'fiscal_item_codes' => FiscalItemCode::withoutTenantScope()->create(['organization_id' => $organizationId])->id,
            'fiscal_outbox' => $this->outbox($organizationId, $invoice)->id,
            'fiscal_receipts' => FiscalReceipt::withoutTenantScope()->create([
                'organization_id' => $organizationId, 'invoice_id' => $invoice->id, 'outbox_id' => $this->outbox($organizationId, $invoice)->id,
                'jurisdiction' => 'ba-srp', 'kind' => FiscalKind::Sale, 'request_id' => Str::random(32), 'fiscal_number' => 'N-'.Str::random(8),
            ])->id,
            default => throw new \InvalidArgumentException($table),
        };
    }

    private function outbox(string $organizationId, Invoice $invoice): FiscalOutbox
    {
        return FiscalOutbox::withoutTenantScope()->create([
            'organization_id' => $organizationId, 'invoice_id' => $invoice->id, 'kind' => FiscalKind::Sale,
            'idempotency_key' => $invoice->id.':sale:'.Str::random(6), 'request_id' => str_replace('-', '', (string) Str::uuid()),
            'status' => 'pending', 'payload' => ['kind' => 'sale'],
        ]);
    }
}
