<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Billing\Installments\InstallmentPlanService;
use App\Domain\Payments\OnlinePayments;
use App\Domain\Payments\PaymentGateway;
use App\Domain\Payments\PaymentRejected;
use App\Domain\Payments\PaymentsDisabled;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class MonriTest extends DatabaseTestCase
{
    use BuildsSchool;

    private const array CONFIG = ['enabled' => true, 'authenticity_token' => 'tok', 'merchant_key' => 'secret-key', 'base_url' => 'https://ipgtest.monri.com', 'callback_tolerance_seconds' => 600];

    private function enable(): void
    {
        config(['payments.driver' => 'monri', 'payments.monri' => self::CONFIG]);
    }

    /** @return array{0: Student, 1: Invoice} */
    private function invoice(string $amount = '120.00'): array
    {
        $this->school();
        [$student] = $this->student();

        return [$student, Invoice::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'invoice_number' => 'R-1', 'invoice_status' => 'issued', 'amount' => $amount, 'currency' => 'BAM'])];
    }

    private function signed(array $payload, ?int $time = null): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $ts = (string) ($time ?? time());

        return [$body, 'WP3-callback '.$ts.' '.hash('sha512', self::CONFIG['merchant_key'].$ts.$body)];
    }

    private function postCallback(string $body, ?string $auth)
    {
        return $this->call('POST', '/placanje/monri/'.$this->org->id.'/callback', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => (string) $auth], $body);
    }

    public function test_it_is_disabled_without_flag_or_credentials(): void
    {
        [$student, $invoice] = $this->invoice();

        $this->expectException(PaymentsDisabled::class);
        app(OnlinePayments::class)->start($student, $invoice);
    }

    public function test_disabled_callback_endpoint_is_not_reachable_without_credentials(): void
    {
        $this->school();
        $this->postCallback('{}', 'WP3-callback 1 x')->assertNotFound();
    }

    public function test_checkout_fields_are_signed_and_intent_targets_the_remaining_balance(): void
    {
        $this->enable();
        [$student, $invoice] = $this->invoice();
        Payment::create(['organization_id' => $this->org->id, 'invoice_id' => $invoice->id, 'payment_status' => 'paid', 'amount' => '20.00']);

        $intent = app(OnlinePayments::class)->start($student, $invoice);
        $form = app(PaymentGateway::class)->checkout($intent, ['name' => 'Amir', 'email' => 'a@example.test', 'locale' => 'bs', 'success_url' => 'https://x/s', 'cancel_url' => 'https://x/c', 'callback_url' => 'https://x/cb']);

        $this->assertSame('100.00', $intent->amount);
        $this->assertSame('10000', $form['fields']['amount']);
        $this->assertSame(hash('sha512', 'secret-key'.$intent->order_number.'10000BAM'), $form['fields']['digest']);
        $this->assertStringEndsWith('/v2/form', $form['action']);
        $this->assertStringNotContainsString('secret-key', json_encode($form));
    }

    public function test_approved_callback_creates_one_payment_and_duplicates_are_idempotent(): void
    {
        $this->enable();
        [$student, $invoice] = $this->invoice('120.00');
        $intent = app(OnlinePayments::class)->start($student, $invoice);
        [$body, $auth] = $this->signed(['order_number' => $intent->order_number, 'status' => 'approved', 'amount' => 12000, 'currency' => 'BAM', 'id' => 'tx-1']);

        $this->postCallback($body, $auth)->assertOk()->assertJson(['status' => 'paid']);
        $this->postCallback($body, $auth)->assertOk()->assertJson(['status' => 'duplicate']);
        $this->postCallback($body, $auth)->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, Payment::query()->where('invoice_id', $invoice->id)->count());
        $this->assertSame('paid', $invoice->fresh()->invoice_status->value);
        $this->assertSame('paid', PaymentIntent::query()->firstOrFail()->status);
        $this->assertSame('monri:tx-1', Payment::query()->firstOrFail()->reference);
    }

    public function test_bad_signature_stale_timestamp_and_amount_mismatch_never_create_payments(): void
    {
        $this->enable();
        [$student, $invoice] = $this->invoice('120.00');
        $intent = app(OnlinePayments::class)->start($student, $invoice);
        $payload = ['order_number' => $intent->order_number, 'status' => 'approved', 'amount' => 12000, 'currency' => 'BAM', 'id' => 'tx-1'];

        [$body] = $this->signed($payload);
        $this->postCallback($body, 'WP3-callback '.time().' '.str_repeat('a', 128))->assertUnauthorized();
        $this->postCallback($body, null)->assertUnauthorized();
        [$old, $oldAuth] = $this->signed($payload, time() - 7200);
        $this->postCallback($old, $oldAuth)->assertUnauthorized();

        [$low, $lowAuth] = $this->signed(['amount' => 100] + $payload);
        $this->postCallback($low, $lowAuth)->assertOk()->assertJson(['status' => 'mismatch']);

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('failed', PaymentIntent::query()->firstOrFail()->status);
        $this->assertSame(1, DB::table('access_audit_logs')->where('action', 'payment.amount_mismatch')->count());
    }

    public function test_declined_callback_marks_failed_and_unknown_order_is_404(): void
    {
        $this->enable();
        [$student, $invoice] = $this->invoice();
        $intent = app(OnlinePayments::class)->start($student, $invoice);

        [$body, $auth] = $this->signed(['order_number' => $intent->order_number, 'status' => 'declined', 'amount' => 12000, 'currency' => 'BAM']);
        $this->postCallback($body, $auth)->assertOk()->assertJson(['status' => 'failed']);
        $this->assertSame(0, Payment::query()->count());

        [$other, $otherAuth] = $this->signed(['order_number' => 'NOPE', 'status' => 'approved', 'amount' => 1, 'currency' => 'BAM']);
        $this->postCallback($other, $otherAuth)->assertNotFound();
    }

    public function test_installment_intent_uses_first_unpaid_installment_and_foreign_invoices_are_rejected(): void
    {
        $this->enable();
        [$student, $invoice] = $this->invoice('300.00');
        app(InstallmentPlanService::class)->create($invoice, 3, CarbonImmutable::parse('2027-01-10'));

        $intent = app(OnlinePayments::class)->start($student, $invoice, true);
        $this->assertSame(['100.00', 1], [$intent->amount, $intent->installment_position]);

        [, $otherEnrollment] = $this->student();
        $other = Student::query()->findOrFail($otherEnrollment->student_id);
        $this->expectException(PaymentRejected::class);
        app(OnlinePayments::class)->start($other, $invoice);
    }
}
