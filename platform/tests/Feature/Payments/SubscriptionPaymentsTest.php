<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Payments\Events\PaymentConfirmed;
use App\Domain\Payments\Gateway\CheckoutContext;
use App\Domain\Payments\Gateway\CheckoutSession;
use App\Domain\Payments\Gateway\Drivers\DisabledGateway;
use App\Domain\Payments\Gateway\Drivers\ManualGateway;
use App\Domain\Payments\Gateway\Drivers\MonriGateway;
use App\Domain\Payments\Gateway\Drivers\StripeGateway;
use App\Domain\Payments\Gateway\PaymentGateway as SubscriptionGateway;
use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\Gateway\PaymentGatewayManager;
use App\Domain\Payments\PaymentGateway as StudentGateway;
use App\Domain\Payments\SubscriptionPayments;
use App\Filament\Platform\Pages\SubscriptionPayments as PlatformPaymentsPage;
use App\Filament\Practice\Pages\SchoolSubscription;
use App\Mail\SubscriptionPaymentReminder;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/**
 * Naplata pretplate skole: izbor drivera, rucni tok, webhook (potpis/duplikat/iznos), fail-closed. Bez mreze (Http::fake).
 * Vidi docs/PAYMENTS.md.
 */
final class SubscriptionPaymentsTest extends DatabaseTestCase
{
    use BuildsSchool;

    private const string STRIPE_SECRET = 'whsec_test_not_a_real_secret';

    private const string MONRI_KEY = 'monri_test_merchant_key_not_real';

    protected function setUp(): void
    {
        parent::setUp();
        $this->configure('manual');
    }

    private function configure(string $driver): void
    {
        config([
            'payments.driver' => $driver,
            'payments.manual' => ['bank_name' => 'Test banka', 'bank_account' => 'TEST-RACUN-0001', 'due_days' => 7, 'reminder_days_before' => 2],
            'payments.company' => ['legal_name' => 'Test Firma d.o.o.', 'address' => 'Test adresa 1', 'tax_id' => 'TEST-ID-1', 'email' => 'podrska@example.test', 'name' => null, 'registration_no' => null],
            'payments.stripe.secret_key' => 'sk_test_not_a_real_key',
            'payments.stripe.webhook_secret' => self::STRIPE_SECRET,
            'payments.monri' => ['enabled' => true, 'authenticity_token' => 'tok', 'merchant_key' => self::MONRI_KEY, 'base_url' => 'https://ipgtest.monri.com', 'callback_tolerance_seconds' => 600],
        ]);
    }

    /** Skola sa ponudom koju je podesio platformski admin (plan + iznos + valuta). */
    private function offerSchool(string $status = 'trial', ?string $endsOn = null): void
    {
        $this->school();
        DB::table('organizations')->where('id', $this->org->id)->update([
            'subscription_plan' => 'start', 'subscription_status' => $status, 'subscription_amount' => '50.00',
            'subscription_currency' => 'BAM', 'subscription_period_ends_on' => $endsOn ?? now()->addDays(10)->toDateString(),
        ]);
        $this->org->refresh();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->actingAs($admin);

        return $admin;
    }

    private function service(): SubscriptionPayments
    {
        return app(SubscriptionPayments::class);
    }

    private function context(): CheckoutContext
    {
        return new CheckoutContext('https://x.test/ok', 'https://x.test/no', 'https://x.test/cb', 'Pretplata');
    }

    private function orgRow(): object
    {
        return DB::table('organizations')->where('id', $this->org->id)->first();
    }

    /** @return array{0: string, 1: string} */
    private function stripeBody(string $eventId, string $reference, int $amount = 5000, string $type = 'checkout.session.completed', string $currency = 'bam'): array
    {
        return [json_encode(['id' => $eventId, 'type' => $type, 'data' => ['object' => [
            'id' => 'cs_test_1', 'client_reference_id' => $reference, 'amount_total' => $amount, 'currency' => $currency, 'payment_status' => 'paid',
        ]]], JSON_THROW_ON_ERROR), $reference];
    }

    private function stripeSignature(string $body, ?int $timestamp = null, string $secret = self::STRIPE_SECRET): string
    {
        $timestamp ??= time();

        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    private function postStripe(string $body, string $signature)
    {
        return $this->call('POST', '/placanje/pretplata/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature], $body);
    }

    private function pendingPayment(): SubscriptionPayment
    {
        return $this->service()->request($this->org->fresh());
    }

    // --- izbor drivera --------------------------------------------------------

    public function test_default_driver_is_manual_without_any_card_keys(): void
    {
        $defaults = require config_path('payments.php');
        $this->assertSame('manual', $defaults['driver']);
        $this->assertSame('manual', app(PaymentGatewayManager::class)->configuredDriver());
    }

    public function test_payments_driver_selects_the_implementation(): void
    {
        $this->configure('manual');
        $this->assertInstanceOf(ManualGateway::class, app(PaymentGatewayManager::class)->active());
        $this->assertInstanceOf(ManualGateway::class, app(SubscriptionGateway::class));

        $this->configure('monri');
        $this->assertInstanceOf(MonriGateway::class, app(PaymentGatewayManager::class)->active());

        $this->configure('stripe');
        $this->assertInstanceOf(StripeGateway::class, app(PaymentGatewayManager::class)->active());
    }

    public function test_driver_without_keys_or_recipient_data_is_not_active(): void
    {
        $this->configure('stripe');
        config(['payments.stripe.secret_key' => null, 'payments.stripe.webhook_secret' => null]);
        $this->assertNull(app(PaymentGatewayManager::class)->active());

        $this->configure('monri');
        config(['payments.monri.enabled' => false]);
        $this->assertNull(app(PaymentGatewayManager::class)->active());
        config(['payments.monri.enabled' => true, 'payments.monri.merchant_key' => '']);
        $this->assertNull(app(PaymentGatewayManager::class)->active());

        $this->configure('manual');
        config(['payments.company.legal_name' => null]);
        $this->assertNull(app(PaymentGatewayManager::class)->active());
        config(['payments.company.legal_name' => 'Test Firma d.o.o.', 'payments.manual.bank_account' => '']);
        $this->assertNull(app(PaymentGatewayManager::class)->active());
    }

    public function test_unknown_driver_activates_nothing_and_gives_only_a_generic_code(): void
    {
        $this->offerSchool();
        $this->configure('paypal');

        $this->assertNull(app(PaymentGatewayManager::class)->active());
        $this->assertInstanceOf(DisabledGateway::class, app(SubscriptionGateway::class));
        try {
            $this->service()->request($this->org->fresh());
            $this->fail('Expected exception');
        } catch (PaymentGatewayException $e) {
            $this->assertSame(PaymentGatewayException::UNAVAILABLE, $e->reason);
        }
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertSame('trial', $this->orgRow()->subscription_status);
    }

    public function test_no_order_without_a_price_set_by_the_platform_admin(): void
    {
        $this->school();   // subscription_status = unconfigured, bez cijene
        $this->assertNull($this->service()->offer($this->org->fresh()));
        try {
            $this->service()->request($this->org->fresh());
            $this->fail('Expected exception');
        } catch (PaymentGatewayException $e) {
            $this->assertSame(PaymentGatewayException::NOT_CONFIGURED_PRICE, $e->reason);
        }
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    // --- rucni tok --------------------------------------------------------------

    public function test_manual_order_has_reference_due_date_and_recipient_data_and_does_not_activate(): void
    {
        $this->offerSchool();
        $payment = $this->pendingPayment();
        $again = $this->pendingPayment();

        $this->assertSame($payment->id, $again->id);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('manual', $payment->driver);
        $this->assertMatchesRegularExpression('/^\d{10}$/', $payment->reference_number);
        $this->assertSame(now()->addDays(7)->toDateString(), $payment->due_on?->toDateString());
        $this->assertSame(5000, $payment->amount_minor);
        $this->assertSame('trial', $this->orgRow()->subscription_status);

        $session = $this->service()->checkout($payment, $this->context());
        $this->assertSame(CheckoutSession::INSTRUCTIONS, $session->type);
        $this->assertSame($payment->reference_number, $session->instructions['reference']);
        $this->assertSame('Test Firma d.o.o.', $session->instructions['recipient']);
        $this->assertSame('TEST-RACUN-0001', $session->instructions['account']);
        $this->assertSame('50,00 BAM', $session->instructions['amount']);
        $this->assertArrayHasKey('due', $session->instructions);
    }

    public function test_admin_confirmation_activates_extends_period_audits_and_fires_event_once(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $end = now()->addDays(10)->toDateString();
        $this->offerSchool('active', $end);
        $payment = $this->pendingPayment();
        $admin = $this->admin();

        $this->assertTrue($this->service()->confirmManually($payment, $admin->id, 'Izvod 12.12.'));
        $this->assertFalse($this->service()->confirmManually($payment->fresh(), $admin->id));

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame($admin->id, $payment->confirmed_by_user_id);
        $this->assertSame('Izvod 12.12.', $payment->confirmation_note);
        $row = $this->orgRow();
        $this->assertSame('active', $row->subscription_status);
        $this->assertSame(CarbonImmutable::parse($end)->addMonthNoOverflow()->toDateString(), $row->subscription_period_ends_on);

        $audit = DB::table('access_audit_logs')->where('action', 'subscription_payment.confirm_manual')->get();
        $this->assertCount(1, $audit);
        $this->assertSame($admin->id, $audit[0]->actor_user_id);
        $this->assertSame($payment->id, $audit[0]->resource_id);

        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
        Event::assertDispatched(PaymentConfirmed::class, fn (PaymentConfirmed $e): bool => $e->paymentId === $payment->id && $e->amountMinor === 5000 && $e->driver === 'manual');
    }

    public function test_trial_school_gets_a_month_from_today_after_payment(): void
    {
        $this->offerSchool('trial', now()->addDays(3)->toDateString());
        $payment = $this->pendingPayment();
        $this->service()->confirmManually($payment, $this->admin()->id);

        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $this->orgRow()->subscription_period_ends_on);
    }

    public function test_manual_confirmation_requires_a_platform_admin(): void
    {
        $this->offerSchool();
        $payment = $this->pendingPayment();
        $this->actingAs($this->staff('owner'));

        try {
            $this->service()->confirmManually($payment, 'x');
            $this->fail('Expected 403');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('trial', $this->orgRow()->subscription_status);
    }

    public function test_manual_confirmation_does_not_apply_to_card_payments(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();

        $this->expectException(PaymentGatewayException::class);
        try {
            $this->service()->confirmManually($payment, $this->admin()->id);
        } finally {
            $this->assertSame('pending', $payment->fresh()->status);
        }
    }

    public function test_platform_page_marks_paid_only_for_platform_admin(): void
    {
        $this->offerSchool();
        $payment = $this->pendingPayment();

        $this->actingAs($this->staff('owner'));
        $this->assertFalse(PlatformPaymentsPage::canAccess());

        $admin = $this->admin();
        Filament::setCurrentPanel('platform');
        $this->assertTrue(PlatformPaymentsPage::canAccess());
        Livewire::test(PlatformPaymentsPage::class)
            ->assertSee($payment->reference_number)
            ->set('notes.'.$payment->id, 'Uplata stigla')
            ->call('markPaid', $payment->id);

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame($admin->id, $payment->fresh()->confirmed_by_user_id);
        $this->assertSame('active', $this->orgRow()->subscription_status);
    }

    public function test_school_page_issues_manual_order_and_shows_instructions_without_a_card(): void
    {
        $this->offerSchool();
        $this->actingAs($this->staff('owner'))->withSession(['active_organization_id' => $this->org->id]);

        $this->get('/practice/pretplata')->assertOk()->assertSee(__('subscription.pay.issue_order'))->assertDontSee(__('subscription.pay.pay_card'));

        Livewire::test(SchoolSubscription::class)->call('requestPayment')
            ->assertSee(__('subscription.pay.instructions_title'))->assertSee('TEST-RACUN-0001')->assertDontSee(__('subscription.pay.continue_card'));

        $this->assertSame(1, SubscriptionPayment::query()->count());
        $this->assertSame('trial', $this->orgRow()->subscription_status);
    }

    public function test_school_page_shows_generic_message_when_driver_is_unavailable_or_price_missing(): void
    {
        $this->offerSchool();
        $this->actingAs($this->staff('owner'))->withSession(['active_organization_id' => $this->org->id]);

        $this->configure('paypal');
        $this->get('/practice/pretplata')->assertOk()->assertSee(__('subscription.pay.unavailable'))->assertDontSee(__('subscription.pay.issue_order'));

        $this->configure('manual');
        DB::table('organizations')->where('id', $this->org->id)->update(['subscription_amount' => null, 'subscription_currency' => null]);
        $this->get('/practice/pretplata')->assertOk()->assertSee(__('subscription.pay.no_price'));
    }

    public function test_reminder_goes_to_owner_once_a_day_for_orders_due_soon_only(): void
    {
        Mail::fake();
        $this->offerSchool();
        $owner = $this->staff('owner');
        $payment = $this->pendingPayment();

        $this->artisan('payments:remind-subscriptions')->assertSuccessful();
        Mail::assertNothingSent();   // rok za 7 dana, horizont 2 dana

        DB::table('subscription_payments')->where('id', $payment->id)->update(['due_on' => now()->addDay()->toDateString()]);
        $this->artisan('payments:remind-subscriptions')->assertSuccessful();
        $this->artisan('payments:remind-subscriptions')->assertSuccessful();

        Mail::assertSent(SubscriptionPaymentReminder::class, 1);
        Mail::assertSent(SubscriptionPaymentReminder::class, fn ($mail): bool => $mail->hasTo($owner->email));
    }

    // --- webhook (Stripe) ----------------------------------------------------------

    public function test_stripe_webhook_with_valid_signature_activates_and_fires_event(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();
        [$body] = $this->stripeBody('evt_1', $payment->reference_number);

        $this->postStripe($body, $this->stripeSignature($body))->assertOk()->assertJson(['status' => 'processed']);

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $this->orgRow()->subscription_status);
        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $this->orgRow()->subscription_period_ends_on);
        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
    }

    public function test_stripe_webhook_rejects_bad_wrong_stale_missing_and_tampered_signatures(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();
        [$body] = $this->stripeBody('evt_2', $payment->reference_number);

        $this->postStripe($body, 't='.time().',v1='.str_repeat('0', 64))->assertStatus(400);
        $this->postStripe($body, $this->stripeSignature($body, null, 'whsec_other'))->assertStatus(400);
        $this->postStripe($body, $this->stripeSignature($body, time() - 3600))->assertStatus(400);
        $this->postStripe($body, '')->assertStatus(400);
        [$tampered] = $this->stripeBody('evt_2', $payment->reference_number, 1);
        $this->postStripe($tampered, $this->stripeSignature($body))->assertStatus(400);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('trial', $this->orgRow()->subscription_status);
        $this->assertSame(0, DB::table('payment_webhook_events')->count());
    }

    public function test_stripe_webhook_same_event_id_twice_is_one_activation(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();
        [$body] = $this->stripeBody('evt_dup', $payment->reference_number);
        $signature = $this->stripeSignature($body);

        $this->postStripe($body, $signature)->assertOk()->assertJson(['status' => 'processed']);
        $this->postStripe($body, $signature)->assertOk()->assertJson(['status' => 'duplicate']);

        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
        $this->assertSame(1, DB::table('payment_webhook_events')->where('event_id', 'evt_dup')->count());
        $this->assertSame(now()->addMonthNoOverflow()->toDateString(), $this->orgRow()->subscription_period_ends_on, 'period extended once');
    }

    public function test_stripe_second_event_for_an_already_paid_order_does_not_extend_again(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();
        foreach (['evt_a', 'evt_b'] as $id) {
            [$body] = $this->stripeBody($id, $payment->reference_number);
            $this->postStripe($body, $this->stripeSignature($body))->assertOk();
        }

        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
    }

    public function test_stripe_webhook_amount_or_currency_mismatch_activates_nothing_and_audits_denial(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();

        [$low] = $this->stripeBody('evt_low', $payment->reference_number, 100);
        $this->postStripe($low, $this->stripeSignature($low))->assertOk()->assertJson(['status' => 'mismatch']);
        [$cur] = $this->stripeBody('evt_cur', $payment->reference_number, 5000, 'checkout.session.completed', 'eur');
        $this->postStripe($cur, $this->stripeSignature($cur))->assertOk()->assertJson(['status' => 'mismatch']);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('trial', $this->orgRow()->subscription_status);
        $this->assertSame(2, DB::table('access_audit_logs')->where('action', 'subscription_payment.amount_mismatch')->where('result', 'denied')->count());
    }

    public function test_stripe_webhook_unknown_reference_failure_and_irrelevant_events(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        $payment = $this->pendingPayment();

        [$unknown] = $this->stripeBody('evt_unknown', '0000000000');
        $this->postStripe($unknown, $this->stripeSignature($unknown))->assertOk()->assertJson(['status' => 'unknown_order']);

        $ping = json_encode(['id' => 'evt_ping', 'type' => 'customer.created', 'data' => ['object' => []]], JSON_THROW_ON_ERROR);
        $this->postStripe($ping, $this->stripeSignature($ping))->assertOk()->assertJson(['status' => 'ignored']);
        $this->assertSame('trial', $this->orgRow()->subscription_status);

        [$failed] = $this->stripeBody('evt_fail', $payment->reference_number, 5000, 'checkout.session.async_payment_failed');
        $this->postStripe($failed, $this->stripeSignature($failed))->assertOk()->assertJson(['status' => 'failed_recorded']);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('trial', $this->orgRow()->subscription_status);
    }

    public function test_webhook_for_inactive_or_unknown_driver_is_404_and_changes_nothing(): void
    {
        $this->offerSchool();
        $payment = $this->pendingPayment();   // driver = manual
        [$body] = $this->stripeBody('evt_x', $payment->reference_number);

        $this->postStripe($body, $this->stripeSignature($body))->assertNotFound();   // stripe nije konfigurisani driver
        $this->postJson('/placanje/pretplata/manual/webhook', [])->assertNotFound();
        $this->postJson('/placanje/pretplata/paypal/webhook', [])->assertNotFound();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('trial', $this->orgRow()->subscription_status);
    }

    // --- Stripe HTTP -------------------------------------------------------------------

    public function test_stripe_checkout_calls_checkout_sessions_api_and_returns_redirect(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_9', 'url' => 'https://checkout.stripe.test/c/pay/cs_test_9'], 200)]);
        $payment = $this->pendingPayment();

        $session = $this->service()->checkout($payment, $this->context());

        $this->assertSame(CheckoutSession::REDIRECT, $session->type);
        $this->assertSame('https://checkout.stripe.test/c/pay/cs_test_9', $session->url);
        $this->assertSame('cs_test_9', $payment->fresh()->provider_reference);
        Http::assertSent(fn ($r): bool => $r->hasHeader('Authorization', 'Bearer sk_test_not_a_real_key')
            && $r['mode'] === 'payment' && $r['client_reference_id'] === $payment->reference_number
            && $r['line_items'][0]['price_data']['unit_amount'] === 5000 && $r['line_items'][0]['price_data']['currency'] === 'bam');
    }

    public function test_provider_error_does_not_leak_the_key_or_raw_response(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        Http::fake(['api.stripe.com/*' => Http::response(['error' => ['message' => 'Invalid API Key provided: sk_test_not_a_real_key']], 401)]);
        $payment = $this->pendingPayment();

        try {
            $this->service()->checkout($payment, $this->context());
            $this->fail('Expected exception');
        } catch (PaymentGatewayException $e) {
            $this->assertSame(PaymentGatewayException::PROVIDER_ERROR, $e->reason);
            $this->assertStringNotContainsString('sk_test', $e->getMessage());
        }
    }

    public function test_stripe_refund_uses_payment_intent_and_idempotency_key_manual_and_monri_cannot_refund(): void
    {
        $this->offerSchool();
        $this->configure('stripe');
        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_r' => Http::response(['id' => 'cs_test_r', 'payment_intent' => 'pi_test_1'], 200),
            'api.stripe.com/v1/refunds' => Http::response(['id' => 're_test_1'], 200),
        ]);
        $payment = $this->pendingPayment();
        DB::table('subscription_payments')->where('id', $payment->id)->update(['status' => 'paid', 'provider_reference' => 'cs_test_r']);
        $this->admin();

        $refunded = $this->service()->refund($payment->fresh());

        $this->assertSame('refunded', $refunded->status);
        $this->assertSame(5000, $refunded->refunded_amount_minor);
        Http::assertSent(fn ($r): bool => str_ends_with($r->url(), '/v1/refunds') && $r->hasHeader('Idempotency-Key') && $r['payment_intent'] === 'pi_test_1' && $r['amount'] === 5000);

        $this->assertFalse(app(ManualGateway::class)->supports(SubscriptionGateway::FEATURE_REFUND));
        $this->assertFalse(app(MonriGateway::class)->supports(SubscriptionGateway::FEATURE_REFUND));
        $this->assertTrue(app(StripeGateway::class)->supports(SubscriptionGateway::FEATURE_REFUND));
    }

    // --- Monri (iza interfejsa, postojeci kod) --------------------------------------------

    public function test_monri_driver_reuses_existing_form_and_callback_signature(): void
    {
        $this->offerSchool();
        $this->configure('monri');
        $payment = $this->pendingPayment();

        $session = $this->service()->checkout($payment, $this->context());
        $this->assertSame(CheckoutSession::FORM, $session->type);
        $this->assertSame('https://ipgtest.monri.com/v2/form', $session->url);
        $this->assertSame(hash('sha512', self::MONRI_KEY.$payment->reference_number.'5000BAM'), $session->fields['digest']);

        $body = json_encode(['id' => 'tx-1', 'order_number' => $payment->reference_number, 'amount' => 5000, 'currency' => 'BAM', 'status' => 'approved'], JSON_THROW_ON_ERROR);
        $ts = (string) time();
        $post = fn (string $auth) => $this->call('POST', '/placanje/pretplata/monri/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => $auth], $body);

        $post('WP3-callback '.$ts.' '.str_repeat('a', 128))->assertStatus(400);
        $this->assertSame('trial', $this->orgRow()->subscription_status);

        $post('WP3-callback '.$ts.' '.hash('sha512', self::MONRI_KEY.$ts.$body))->assertOk()->assertJson(['status' => 'processed']);
        $post('WP3-callback '.$ts.' '.hash('sha512', self::MONRI_KEY.$ts.$body))->assertOk()->assertJson(['status' => 'duplicate']);
        $this->assertSame('active', $this->orgRow()->subscription_status);
    }

    public function test_student_invoice_card_payment_is_available_only_when_driver_is_monri(): void
    {
        $this->school();
        $this->configure('manual');
        $this->assertFalse(app(StudentGateway::class)->isUsable(), 'manual driver: no card for invoices even with Monri keys present');

        $this->configure('monri');
        $this->assertTrue(app(StudentGateway::class)->isUsable());

        $this->configure('stripe');
        $this->assertFalse(app(StudentGateway::class)->isUsable());
    }
}
