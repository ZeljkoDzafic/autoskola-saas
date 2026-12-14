<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Payments\FakeRefundGateway;
use App\Domain\Payments\MonriRefundGateway;
use App\Domain\Payments\PaymentRejected;
use App\Domain\Payments\RefundFailedException;
use App\Domain\Payments\RefundGateway;
use App\Domain\Payments\RefundService;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Models\PaymentRefund;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class PayOnlineAndRefundTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private const array MONRI = ['enabled' => true, 'authenticity_token' => 'tok', 'merchant_key' => 'secret-key', 'base_url' => 'https://ipgtest.monri.com', 'callback_tolerance_seconds' => 600];

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.driver' => 'monri', 'payments.monri' => self::MONRI, 'payments.refund_driver' => 'fake']);
        FakeRefundGateway::reset();
    }

    /** @return array{0: Student, 1: Invoice} */
    private function invoice(string $amount = '120.00'): array
    {
        $this->school();
        [$student, , $this->learner] = $this->student();

        return [$student, Invoice::create(['organization_id' => $this->org->id, 'student_id' => $student->id, 'invoice_number' => 'R-1', 'invoice_status' => 'issued', 'amount' => $amount, 'currency' => 'BAM'])];
    }

    private function asLearner()
    {
        return $this->actingAs($this->learner)->withSession(['active_organization_id' => $this->org->id]);
    }

    private function paidOnline(Invoice $invoice, Student $student): Payment
    {
        $intent = PaymentIntent::create(['organization_id' => $this->org->id, 'invoice_id' => $invoice->id, 'student_id' => $student->id, 'provider' => 'monri', 'order_number' => 'AS'.strtoupper(substr(md5((string) microtime()), 0, 10)), 'amount' => $invoice->amount, 'currency' => 'BAM', 'status' => 'paid']);
        $payment = Payment::create(['organization_id' => $this->org->id, 'invoice_id' => $invoice->id, 'payment_status' => 'paid', 'amount' => $invoice->amount, 'paid_on' => now(), 'reference' => 'monri:tx-1']);
        $intent->forceFill(['payment_id' => $payment->id])->save();
        $invoice->forceFill(['invoice_status' => 'paid'])->save();

        return $payment;
    }

    public function test_portal_lists_invoices_and_offers_online_payment_when_gateway_is_usable(): void
    {
        [, $invoice] = $this->invoice();

        $this->asLearner()->get('/student/racuni')->assertOk()->assertSee('R-1')->assertSee(__('payonline.pay'));

        config(['payments.monri.enabled' => false]);
        $this->asLearner()->get('/student/racuni')->assertOk()->assertSee('R-1')->assertDontSee(__('payonline.pay'))->assertSee(__('payonline.unavailable'));
    }

    public function test_pay_creates_intent_and_renders_signed_redirect_form_with_scoped_csp(): void
    {
        [, $invoice] = $this->invoice();

        $response = $this->asLearner()->post('/student/racuni/'.$invoice->id.'/plati');

        $response->assertOk()->assertSee('https://ipgtest.monri.com/v2/form', false)->assertSee('name="digest"', false)->assertDontSee('secret-key');
        $this->assertStringContainsString("form-action 'self' https://ipgtest.monri.com;", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertSame(1, PaymentIntent::query()->where('invoice_id', $invoice->id)->where('status', 'pending')->count());
        $this->get('/')->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
    }

    public function test_pay_rejects_other_students_invoice_disabled_gateway_and_plan_without_feature(): void
    {
        [, $invoice] = $this->invoice();
        $other = Student::factory()->create(['organization_id' => $this->org->id]);
        $foreign = Invoice::create(['organization_id' => $this->org->id, 'student_id' => $other->id, 'invoice_number' => 'R-2', 'invoice_status' => 'issued', 'amount' => '10.00', 'currency' => 'BAM']);
        $this->asLearner()->post('/student/racuni/'.$foreign->id.'/plati')->assertNotFound();

        config(['plans.unsubscribed_plan' => 'free']);
        $this->asLearner()->post('/student/racuni/'.$invoice->id.'/plati')->assertRedirect('/student/racuni');
        $this->assertSame(0, PaymentIntent::query()->count());

        config(['plans.unsubscribed_plan' => 'business', 'payments.monri.enabled' => false]);
        $this->asLearner()->post('/student/racuni/'.$invoice->id.'/plati')->assertRedirect('/student/racuni');
        $this->assertSame(0, PaymentIntent::query()->count());
    }

    public function test_return_pages_do_not_change_any_state(): void
    {
        [, $invoice] = $this->invoice();

        $this->asLearner()->get('/student/racuni/povratak/uspjeh')->assertOk()->assertSee(__('payonline.return.success'));
        $this->asLearner()->get('/student/racuni/povratak/otkazano')->assertOk();
        $this->assertSame('issued', $invoice->fresh()->invoice_status->value);
    }

    public function test_full_refund_marks_payment_refunded_reopens_invoice_and_audits(): void
    {
        [$student, $invoice] = $this->invoice();
        $payment = $this->paidOnline($invoice, $student);
        $service = app(RefundService::class);

        $refund = $service->refund($payment, $this->staff(), 'Greska');

        $this->assertSame('succeeded', $refund->status);
        $this->assertSame('refunded', $payment->fresh()->payment_status->value);
        $this->assertSame('issued', $invoice->fresh()->invoice_status->value);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'payment.refunded', 'resource_id' => $payment->id]);

        $this->expectException(PaymentRejected::class);
        $service->refund($payment->fresh(), $this->staff());
    }

    public function test_refund_is_idempotent_per_refund_and_failure_keeps_payment_paid_with_history(): void
    {
        [$student, $invoice] = $this->invoice();
        $payment = $this->paidOnline($invoice, $student);
        $service = app(RefundService::class);

        FakeRefundGateway::$failWith = 'declined';
        try {
            $service->refund($payment, $this->staff());
            $this->fail('expected failure');
        } catch (RefundFailedException $e) {
            $this->assertSame('declined', $e->reason);
        }
        $this->assertSame('paid', $payment->fresh()->payment_status->value);
        $this->assertSame(['failed'], PaymentRefund::query()->pluck('status')->all());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'payment.refund_failed']);

        FakeRefundGateway::$failWith = null;
        $service->refund($payment->fresh(), $this->staff());
        $this->assertSame(['failed', 'succeeded'], PaymentRefund::query()->orderBy('created_at')->pluck('status')->all());
        $this->assertCount(1, FakeRefundGateway::$refunds);
    }

    public function test_monri_adapter_never_invents_an_api_and_fails_with_not_confirmed(): void
    {
        config(['payments.refund_driver' => 'monri', 'payments.monri.refunds_enabled' => true]);
        $this->assertInstanceOf(MonriRefundGateway::class, app(RefundGateway::class));
        [$student, $invoice] = $this->invoice();
        $payment = $this->paidOnline($invoice, $student);

        try {
            app(RefundService::class)->refund($payment, $this->staff());
            $this->fail('expected failure');
        } catch (RefundFailedException $e) {
            $this->assertSame('not_confirmed', $e->reason);
        }
        $this->assertSame('paid', $payment->fresh()->payment_status->value);

        config(['payments.monri.refunds_enabled' => false]);
        $this->expectException(PaymentRejected::class);
        app(RefundService::class)->refund($payment, $this->staff());
    }

    public function test_refund_requires_billing_permission_online_origin_and_unfiscalized_invoice(): void
    {
        [$student, $invoice] = $this->invoice();
        $payment = $this->paidOnline($invoice, $student);
        $service = app(RefundService::class);

        try {
            $service->refund($payment, $this->instructor('I', true)->user);
            $this->fail('expected authorization failure');
        } catch (AuthorizationException) {
            $this->assertSame(0, PaymentRefund::query()->count());
        }

        $manual = Payment::create(['organization_id' => $this->org->id, 'invoice_id' => $invoice->id, 'payment_status' => 'paid', 'amount' => '5.00', 'paid_on' => now()]);
        $this->assertSame('not_online', $service->reason($manual));

        DB::table('invoices')->where('id', $invoice->id)->update(['fiscal_receipt_number' => 'F-1', 'fiscal_jurisdiction' => 'ba-fbih', 'fiscalized_at' => now(), 'fiscal_payload' => '{}']);
        $this->assertSame('fiscalized', $service->reason($payment));
        $this->assertFalse($service->canRefund($payment));
    }

    public function test_payment_refunds_are_tenant_isolated_under_restricted_role(): void
    {
        [$student, $invoice] = $this->invoice();
        app(RefundService::class)->refund($this->paidOnline($invoice, $student), $this->staff());
        $mine = $this->org->id;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('payment_refunds')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine]);

            return [$foreign, DB::table('payment_refunds')->count()];
        });

        $this->assertSame([0, 1], $counts);
    }
}
