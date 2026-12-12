<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Domain\Billing\Installments\InstallmentPlanService;
use App\Domain\Billing\Installments\OverdueReport;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ConsentService;
use App\Domain\Messaging\ReminderService;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class InstallmentRemindersTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function invoice(string $studentId, string $amount = '300.00', string $status = 'issued', ?string $dueOn = null): Invoice
    {
        return Invoice::create([
            'organization_id' => $this->org->id, 'student_id' => $studentId, 'invoice_number' => 'R-'.random_int(1000, 9999), 'invoice_status' => $status,
            'issued_on' => '2027-01-01', 'due_on' => $dueOn, 'amount' => $amount, 'currency' => 'BAM',
        ]);
    }

    private function pay(Invoice $invoice, string $amount): void
    {
        Payment::create(['organization_id' => $this->org->id, 'invoice_id' => $invoice->id, 'amount' => $amount, 'payment_status' => 'paid', 'paid_on' => '2027-02-01']);
    }

    public function test_overdue_report_uses_dates_and_confirmed_payments_fifo(): void
    {
        $this->school();
        [$student] = $this->student();
        $invoice = $this->invoice($student->id);
        app(InstallmentPlanService::class)->create($invoice, 3, CarbonImmutable::parse('2027-02-01'));
        $this->pay($invoice, '150.00'); // rata 1 (100) placena, rata 2 (100) pola

        $items = (new OverdueReport)->items($this->org->id, CarbonImmutable::parse('2027-03-05'));
        $overdue = array_values(array_filter($items, fn (array $i): bool => $i['days_overdue'] >= 1));

        $this->assertCount(1, $overdue, 'only installment 2 is overdue and unpaid; installment 3 is due 2027-04-01');
        $this->assertSame('50.00', $overdue[0]['outstanding']);
        $this->assertSame(4, $overdue[0]['days_overdue']);

        $byStudent = (new OverdueReport)->byStudent($this->org->id, CarbonImmutable::parse('2027-03-05'));
        $this->assertSame([['student_id' => $student->id, 'name' => $student->full_name, 'items' => 1, 'oldest_days' => 4, 'totals' => ['BAM' => '50.00']]], $byStudent);
    }

    public function test_paid_cancelled_and_draft_invoices_are_not_overdue_and_invoices_without_plan_use_due_date(): void
    {
        $this->school();
        [$student] = $this->student();
        $paid = $this->invoice($student->id, '100.00', 'paid', '2027-01-10');
        $this->pay($paid, '100.00');
        $this->invoice($student->id, '100.00', 'cancelled', '2027-01-10');
        $this->invoice($student->id, '100.00', 'draft', '2027-01-10');
        $open = $this->invoice($student->id, '80.00', 'issued', '2027-02-20');
        $this->pay($open, '30.00');

        $rows = (new OverdueReport)->byStudent($this->org->id, CarbonImmutable::parse('2027-03-01'));

        $this->assertSame(['BAM' => '50.00'], $rows[0]['totals']);
        $this->assertSame(9, $rows[0]['oldest_days']);
    }

    public function test_reminders_are_neutral_deduped_and_stop_when_paid(): void
    {
        $this->school();
        [$student] = $this->student();
        $channel = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($channel);
        app(ConsentService::class)->optIn($student, 'viber', 'v-1');
        $invoice = $this->invoice($student->id, '200.00');
        app(InstallmentPlanService::class)->create($invoice, 2, CarbonImmutable::parse('2027-03-10'));
        $service = app(ReminderService::class);
        $at = fn (string $t) => CarbonImmutable::parse($t, 'UTC');

        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-05 10:00')), '5 days before: outside the 3 day window');
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-07 10:00')), '3 days before');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-08 10:00')), 'deduped');
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-11 10:00')), '1 day after due');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-12 10:00')), 'one overdue notice per window');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-08 22:00')), 'outside the sending hours');

        [$due, $late] = [$channel->sent[0][1], $channel->sent[1][1]];
        foreach ([$due, $late] as $text) {
            $this->assertStringContainsString('10.03.2027.', $text);
            $this->assertStringNotContainsString('100', $text, 'no amount in the message');
            $this->assertStringNotContainsString($invoice->invoice_number, $text);
            $this->assertStringContainsString('/student/racuni', $text);
        }

        // Placena prva rata: za nju vise nema podsjetnika; druga je dospjela mjesec poslije.
        $this->pay($invoice, '100.00');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-20 10:00')));
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-04-12 10:00')), 'second installment overdue');
    }

    public function test_overdue_notices_stop_after_the_configured_maximum(): void
    {
        $this->school();
        [$student] = $this->student();
        $channel = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($channel);
        app(ConsentService::class)->optIn($student, 'viber', 'v-1');
        $this->invoice($student->id, '100.00', 'issued', '2027-01-01');

        $this->assertSame(0, app(ReminderService::class)->sendDue($this->org->id, CarbonImmutable::parse('2027-03-10 10:00', 'UTC')), '68 days late: past overdue_notice_max_days');
        $this->assertSame(1, app(ReminderService::class)->sendDue($this->org->id, CarbonImmutable::parse('2027-01-05 10:00', 'UTC')));
    }

    public function test_overdue_page_renders_for_billing_staff(): void
    {
        $this->school();
        [$student] = $this->student();
        $this->invoice($student->id, '100.00', 'issued', '2020-01-01');
        $admin = $this->staff('admin');

        $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id])->get('/practice/dospjele-uplate')
            ->assertOk()->assertSee($student->full_name)->assertSee('100,00 BAM');
        $this->assertSame(1, DB::table('access_audit_logs')->where('action', 'overdue.viewed')->count());
    }
}
