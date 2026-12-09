<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Domain\Billing\Installments\InstallmentPlanService;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Student;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\DatabaseTestCase;

final class InstallmentPlanTest extends DatabaseTestCase
{
    public function test_split_puts_the_rounding_remainder_in_the_last_installment(): void
    {
        $rows = InstallmentPlanService::split('100.00', 3, CarbonImmutable::parse('2026-01-31'));

        $this->assertSame(['33.33', '33.33', '33.34'], array_column($rows, 'amount'));
        $this->assertSame('2026-02-28', $rows[1]['due_on']->toDateString());
        $this->assertSame('2026-03-31', $rows[2]['due_on']->toDateString());
    }

    public function test_split_rejects_invalid_counts_and_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        InstallmentPlanService::split('100.00', 1, CarbonImmutable::now());
    }

    public function test_status_allocates_confirmed_payments_from_the_first_installment(): void
    {
        $organization = Organization::factory()->create();
        $this->selectOrganization($organization->id);
        $student = Student::factory()->create(['organization_id' => $organization->id]);
        $invoice = Invoice::create([
            'organization_id' => $organization->id, 'student_id' => $student->id, 'invoice_number' => 'R-1',
            'invoice_status' => 'issued', 'amount' => 300, 'currency' => 'BAM',
        ]);
        $service = new InstallmentPlanService;
        $service->create($invoice, 3, CarbonImmutable::parse('2026-01-10'));

        Payment::create(['organization_id' => $organization->id, 'invoice_id' => $invoice->id, 'payment_status' => 'paid', 'amount' => 150]);
        Payment::create(['organization_id' => $organization->id, 'invoice_id' => $invoice->id, 'payment_status' => 'pending', 'amount' => 150]);

        $status = $service->status($invoice, CarbonImmutable::parse('2026-02-15'));

        $this->assertSame(['paid', 'overdue', 'open'], array_column($status, 'status'));
        $this->assertSame('100.00', $status[0]['paid']);
        $this->assertSame('50.00', $status[1]['paid']);
        $this->assertSame('0.00', $status[2]['paid']);

        $this->expectException(InvalidArgumentException::class);
        $service->create($invoice, 3, CarbonImmutable::parse('2026-01-10'));
    }
}
