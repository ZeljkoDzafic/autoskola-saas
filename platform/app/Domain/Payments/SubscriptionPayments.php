<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Domain\Billing\Plans\PlanCatalog;
use App\Domain\Payments\Events\PaymentConfirmed;
use App\Domain\Payments\Gateway\CheckoutContext;
use App\Domain\Payments\Gateway\CheckoutSession;
use App\Domain\Payments\Gateway\PaymentGateway;
use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\Gateway\PaymentGatewayManager;
use App\Domain\Payments\Gateway\WebhookEvent;
use App\Domain\Platform\Operations;
use App\Models\Organization;
use App\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Jedina klasa koja mijenja subscription_payments.status i na osnovu uplate aktivira pretplatu skole (organizations.subscription_*).
 * Aktivacija se desava SAMO nakon (a) rucne potvrde platformskog admina za `manual` nalog ili (b) potpisanog, neduplog webhooka
 * cija referenca, iznos i valuta odgovaraju internom nalogu. Sve ostalo je fail-closed. Cijena je ona koju je platformski admin
 * upisao na skolu (subscription_amount/currency uz plan) - nista se ne izmislja. Ovo je preporuka za ljudski pregled (docs/PAYMENTS.md).
 */
final class SubscriptionPayments
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly PlanCatalog $plans,
    ) {}

    /**
     * Ponuda koju je platformski admin podesio skoli (plan + iznos + valuta). Null = nema cijene, nalog se ne izdaje.
     *
     * @return array{plan: string, amount_minor: int, currency: string}|null
     */
    public function offer(Organization $organization): ?array
    {
        $amount = $organization->subscription_amount;
        $currency = $organization->subscription_currency;
        $plan = $organization->subscription_plan;

        if ($plan === null || $this->plans->find($plan) === null || $amount === null || (float) $amount <= 0.0
            || $currency === null || ! in_array($organization->subscription_status, ['trial', 'active', 'past_due'], true)) {
            return null;
        }

        return ['plan' => $plan, 'amount_minor' => MonriGateway::minor($amount), 'currency' => strtoupper(trim($currency))];
    }

    /** Skolska strana (tenant kontekst): otvara ili vraca postojeci nalog za uplatu za aktivni driver. */
    public function request(Organization $organization, ?string $userId = null): SubscriptionPayment
    {
        $gateway = $this->gateways->active() ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        $offer = $this->offer($organization) ?? throw PaymentGatewayException::because(PaymentGatewayException::NOT_CONFIGURED_PRICE);

        return DB::transaction(function () use ($organization, $gateway, $offer, $userId): SubscriptionPayment {
            $pending = SubscriptionPayment::query()->where('organization_id', $organization->id)
                ->where('status', SubscriptionPayment::PENDING)->lockForUpdate()->first();

            if ($pending !== null) {
                if ($pending->driver === $gateway->driver() && $pending->amount_minor === $offer['amount_minor']
                    && $pending->currency === $offer['currency'] && $pending->plan_code === $offer['plan']) {
                    return $pending;
                }
                $pending->update(['status' => SubscriptionPayment::CANCELLED]);
            }

            return SubscriptionPayment::create([
                'organization_id' => $organization->id,
                'plan_code' => $offer['plan'],
                'period_months' => 1,
                'driver' => $gateway->driver(),
                'status' => SubscriptionPayment::PENDING,
                'amount_minor' => $offer['amount_minor'],
                'currency' => $offer['currency'],
                'reference_number' => $this->newReference(),
                'due_on' => $gateway->driver() === 'manual' ? now()->addDays(max(1, config()->integer('payments.manual.due_days', 7)))->toDateString() : null,
                'created_by_user_id' => $userId,
            ]);
        });
    }

    /** Checkout za vec otvoren nalog (driver naloga mora biti i dalje aktivan, inace fail-closed). */
    public function checkout(SubscriptionPayment $payment, CheckoutContext $context): CheckoutSession
    {
        $gateway = $this->gateways->forDriver($payment->driver) ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);

        $session = $gateway->createCheckout($payment, $context);
        if ($session->providerReference !== null && $payment->provider_reference !== $session->providerReference) {
            $payment->update(['provider_reference' => $session->providerReference]);
        }

        return $session;
    }

    /**
     * Rucna potvrda uplate (samo `manual` nalozi, samo platformski admin).
     *
     * @return bool true ako je ova potvrda promijenila stanje; false ako je nalog vec bio placen (idempotentno)
     *
     * @throws PaymentGatewayException (unsupported) za nalog koji nije rucni ili nije u dozvoljenom stanju
     */
    public function confirmManually(SubscriptionPayment $payment, string $adminUserId, ?string $note = null): bool
    {
        abort_unless(Operations::allowed(), 403);

        $confirmed = $this->platform(function () use ($payment, $adminUserId, $note): ?SubscriptionPayment {
            $locked = SubscriptionPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->driver !== 'manual') {
                throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
            }
            if ($locked->status === SubscriptionPayment::PAID) {
                return null;
            }
            if (! in_array($locked->status, [SubscriptionPayment::PENDING, SubscriptionPayment::CANCELLED], true)) {
                throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
            }

            $this->settle($locked, $adminUserId, $note);
            $this->audit($locked, 'subscription_payment.confirm_manual', 'ok', ['rule' => 'platform_admin', 'note' => $note], $adminUserId);

            return $locked;
        });

        if ($confirmed === null) {
            return false;
        }
        $this->announce($confirmed);

        return true;
    }

    /**
     * Webhook: potpis -> idempotencija po event id -> poklapanje naloga/iznosa -> aktivacija.
     *
     * @param  array<string, string>  $headers  nazivi malim slovima
     * @return 'processed'|'duplicate'|'ignored'|'unknown_order'|'mismatch'|'not_pending'|'failed_recorded'
     *
     * @throws PaymentGatewayException (unavailable | invalid_signature | unsupported)
     */
    public function handleWebhook(string $driver, string $rawBody, array $headers): string
    {
        $gateway = $this->gateways->forDriver($driver) ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        if (! $gateway->supports(PaymentGateway::FEATURE_WEBHOOK)) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
        }

        $event = $gateway->handleWebhook($rawBody, $headers);
        if ($event === null) {
            return 'ignored';
        }

        $confirmed = null;
        /** @var 'processed'|'duplicate'|'ignored'|'unknown_order'|'mismatch'|'not_pending'|'failed_recorded' $outcome */
        $outcome = $this->platform(function () use ($driver, $event, &$confirmed): string {
            $inserted = DB::table('payment_webhook_events')->insertOrIgnore([
                'id' => (string) Str::uuid(), 'driver' => $driver, 'event_id' => $event->eventId, 'outcome' => 'processing', 'received_at' => now(),
            ]);
            if ($inserted === 0) {
                return 'duplicate';
            }

            $payment = SubscriptionPayment::query()->where('driver', $driver)->where('reference_number', $event->orderReference)->lockForUpdate()->first();
            $outcome = $payment === null ? 'unknown_order' : $this->applyEvent($payment, $event, $confirmed);

            DB::table('payment_webhook_events')->where('driver', $driver)->where('event_id', $event->eventId)
                ->update(['outcome' => $outcome, 'payment_id' => $payment?->id]);

            return $outcome;
        });

        if ($confirmed instanceof SubscriptionPayment) {
            $this->announce($confirmed);
        }

        return $outcome;
    }

    /** Povrat kroz gateway (samo ako ga driver podrzava); belezi iznos i oznacava puni povrat. Ne mijenja pretplatu. */
    public function refund(SubscriptionPayment $payment, ?int $amountMinor = null): SubscriptionPayment
    {
        abort_unless(Operations::allowed(), 403);
        $gateway = $this->gateways->forDriver($payment->driver) ?? throw PaymentGatewayException::because(PaymentGatewayException::UNAVAILABLE);
        if (! $gateway->supports(PaymentGateway::FEATURE_REFUND)) {
            throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
        }

        return $this->platform(function () use ($payment, $gateway, $amountMinor): SubscriptionPayment {
            $locked = SubscriptionPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $remaining = $locked->amount_minor - $locked->refunded_amount_minor;
            $amount = $amountMinor ?? $remaining;
            if ($locked->status !== SubscriptionPayment::PAID || $amount <= 0 || $amount > $remaining) {
                throw PaymentGatewayException::because(PaymentGatewayException::UNSUPPORTED);
            }

            $result = $gateway->refund($locked, $amount, 'refund-'.$locked->id.'-'.$locked->refunded_amount_minor.'-'.$amount);
            $total = $locked->refunded_amount_minor + $result->amountMinor;
            $locked->update(['refunded_amount_minor' => $total, 'status' => $total >= $locked->amount_minor ? SubscriptionPayment::REFUNDED : SubscriptionPayment::PAID]);
            $this->audit($locked, 'subscription_payment.refund', 'ok', ['rule' => 'gateway_refund', 'amount_minor' => $result->amountMinor], auth()->id() === null ? null : (string) auth()->id());

            return $locked;
        });
    }

    /**
     * Podsjetnik: otvoreni RUCNI nalozi kojima rok istice u narednih N dana ili je istekao; najvise jednom dnevno po nalogu.
     *
     * @param  Closure(SubscriptionPayment): void  $notify
     */
    public function remindDue(Closure $notify): int
    {
        $horizon = now()->addDays(max(0, config()->integer('payments.manual.reminder_days_before', 2)))->toDateString();

        return $this->platform(function () use ($horizon, $notify): int {
            $count = 0;
            SubscriptionPayment::query()->where('driver', 'manual')->where('status', SubscriptionPayment::PENDING)
                ->whereNotNull('due_on')->where('due_on', '<=', $horizon)
                ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<', now()->startOfDay()))
                ->orderBy('due_on')->each(function (SubscriptionPayment $payment) use ($notify, &$count): void {
                    $notify($payment);
                    $payment->update(['last_reminded_at' => now()]);
                    $count++;
                });

            return $count;
        });
    }

    private function applyEvent(SubscriptionPayment $payment, WebhookEvent $event, ?SubscriptionPayment &$confirmed): string
    {
        if ($payment->status !== SubscriptionPayment::PENDING) {
            return 'not_pending';
        }

        if ($event->type === WebhookEvent::FAILED) {
            $payment->update(['status' => SubscriptionPayment::FAILED, 'provider_reference' => $event->providerReference ?? $payment->provider_reference]);

            return 'failed_recorded';
        }

        if ($event->amountMinor !== $payment->amount_minor || strtoupper(trim($event->currency)) !== strtoupper(trim($payment->currency))) {
            $this->audit($payment, 'subscription_payment.amount_mismatch', 'denied', ['rule' => 'webhook_signature'], null);

            return 'mismatch';
        }

        $payment->forceFill(['provider_reference' => $event->providerReference ?? $event->eventId]);
        $this->settle($payment, null, null);
        $this->audit($payment, 'subscription_payment.confirm_webhook', 'ok', ['rule' => 'webhook_signature'], null);
        $confirmed = $payment;

        return 'processed';
    }

    /** Oznaci placeno i produzi pretplatu skole: od kraja vazeceg perioda (ako jos traje) ili od danas, za period_months. */
    private function settle(SubscriptionPayment $payment, ?string $adminUserId, ?string $note): void
    {
        $payment->update([
            'status' => SubscriptionPayment::PAID, 'paid_at' => now(), 'confirmed_by_user_id' => $adminUserId,
            'confirmation_note' => $note,
        ]);

        $org = DB::table('organizations')->where('id', $payment->organization_id)->lockForUpdate()->first(['subscription_status', 'subscription_period_ends_on']);
        $status = $org !== null && is_string($org->subscription_status) ? $org->subscription_status : '';
        $timezone = config()->string('plans.billing_timezone', 'Europe/Sarajevo');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $current = $org !== null && is_string($org->subscription_period_ends_on) ? CarbonImmutable::parse($org->subscription_period_ends_on, $timezone)->startOfDay() : null;
        $base = $current !== null && $current->greaterThanOrEqualTo($today) && in_array($status, ['active', 'past_due'], true) ? $current : $today;

        DB::table('organizations')->where('id', $payment->organization_id)->update([
            'subscription_status' => 'active',
            'subscription_plan' => $payment->plan_code,
            'subscription_period_ends_on' => $base->addMonthsNoOverflow($payment->period_months)->toDateString(),
        ]);
    }

    private function announce(SubscriptionPayment $payment): void
    {
        Log::info('subscription_payment.confirmed', ['payment_id' => $payment->id, 'driver' => $payment->driver]);

        event(new PaymentConfirmed(
            $payment->id, $payment->organization_id, $payment->driver, $payment->amount_minor, trim($payment->currency),
            $payment->reference_number, $payment->confirmed_by_user_id,
        ));
    }

    /** @param array<string, mixed> $context */
    private function audit(SubscriptionPayment $payment, string $action, string $result, array $context, ?string $actorUserId): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $actorUserId, 'acting_organization_id' => $payment->organization_id, 'action' => $action,
            'resource_type' => 'subscription_payment', 'resource_id' => $payment->id, 'result' => $result,
            'context' => json_encode($context + ['driver' => $payment->driver, 'reference' => $payment->reference_number], JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * Platformski kontekst (RLS `autoskola.platform_operations`). Pozivaju ga samo tokovi koji sami dokazuju ovlastenje:
     * potpisan webhook, ovjeren platformski admin (provjera iznad) ili scheduler.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function platform(Closure $work): mixed
    {
        return DB::transaction(function () use ($work) {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");

            return $work();
        });
    }

    private function newReference(): string
    {
        for ($i = 0; $i < 8; $i++) {
            $reference = (string) random_int(1_000_000_000, 9_999_999_999);
            if (! SubscriptionPayment::query()->where('reference_number', $reference)->exists()) {
                return $reference;
            }
        }

        throw PaymentGatewayException::because(PaymentGatewayException::PROVIDER_ERROR);
    }
}
