<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Models\Invoice;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class FinanceExportTest extends DatabaseTestCase
{
    use BuildsSchool;

    public function test_invoices_and_payments_export_for_the_year_only_for_own_school_without_formula_injection(): void
    {
        $this->school();
        [$student] = $this->student();
        $invoice = Invoice::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'invoice_number' => '=R-1', 'invoice_status' => 'issued', 'issued_on' => '2027-03-01', 'amount' => '100.00', 'currency' => 'BAM']);
        $old = Invoice::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'invoice_number' => 'R-OLD', 'invoice_status' => 'issued', 'issued_on' => '2026-03-01', 'amount' => '50.00', 'currency' => 'BAM']);
        Payment::create(['organization_id' => $this->org->id, 'invoice_id' => $invoice->id, 'payment_status' => 'paid', 'amount' => '40.00', 'paid_on' => '2027-03-05', 'reference' => 'monri:tx-1']);
        $this->assertNotNull($old->id);

        $other = Organization::factory()->create();
        $this->selectOrganization($other->id);
        $this->org = $other;
        [$foreignStudent] = $this->student();
        Invoice::create(['organization_id' => $other->id, 'student_id' => $foreignStudent->id, 'invoice_number' => 'R-FOREIGN', 'invoice_status' => 'issued', 'issued_on' => '2027-03-01', 'amount' => '9.00', 'currency' => 'BAM']);

        $this->org = Organization::query()->where('id', '!=', $other->id)->firstOrFail();
        $this->selectOrganization($this->org->id);
        $staff = $this->staff();
        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id]);

        $csv = $this->get('/practice/izvjestaji/invoices.csv?year=2027')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=R-1", $csv);
        $this->assertStringContainsString('100.00,BAM,40.00', $csv);
        $this->assertStringNotContainsString('R-OLD', $csv);
        $this->assertStringNotContainsString('R-FOREIGN', $csv);

        $payments = $this->get('/practice/izvjestaji/payments.csv?year=2027')->assertOk()->streamedContent();
        $this->assertStringContainsString('monri:tx-1', $payments);
        $this->assertStringContainsString('40.00', $payments);

        $this->get('/practice/izvjestaji/unknown.csv')->assertNotFound();
        $this->assertSame(2, DB::table('access_audit_logs')->where('action', 'finance.exported')->count());
    }

    public function test_export_is_forbidden_without_billing_permission_and_for_guests(): void
    {
        $this->school();
        $this->get('/practice/izvjestaji/invoices.csv')->assertRedirect();
        $user = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $this->org->id, 'user_id' => $user->id, 'role' => 'instructor', 'permissions' => ['student.read']]);

        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])->get('/practice/izvjestaji/invoices.csv')->assertForbidden();
    }
}
