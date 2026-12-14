<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Payments\Gateway\CheckoutContext;
use App\Domain\Payments\Gateway\CheckoutSession;
use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\Gateway\PaymentGatewayManager;
use App\Domain\Payments\SubscriptionPayments;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Organization;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

final class SchoolSubscription extends Page
{
    protected static ?string $slug = 'pretplata';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.school-subscription';

    /** @var array{action: string, fields: array<string, string>}|null forma za karticno placanje (Monri) */
    public ?array $cardForm = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->id();

        return $user instanceof User && $organizationId !== null
            && $user->organizationMemberships()->where('organization_id', $organizationId)
                ->whereIn('role', ['owner', 'admin'])->where('active_from', '<=', today())
                ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>=', today()))->exists();
    }

    public static function getNavigationLabel(): string
    {
        return __('plans.title');
    }

    public function getTitle(): string
    {
        return __('plans.title');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organization = Organization::query()->findOrFail(app(TenantContext::class)->id());
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organization->id,
            'action' => 'subscription.viewed', 'resource_type' => 'organization', 'resource_id' => $organization->id,
        ]);

        $plans = app(EntitlementService::class);
        $payments = app(SubscriptionPayments::class);
        $pending = SubscriptionPayment::query()->where('organization_id', $organization->id)->where('status', SubscriptionPayment::PENDING)->first();

        return [
            'organization' => $organization, 'state' => $plans->state($organization->id), 'usage' => $plans->overview($organization->id),
            'selfServe' => (bool) config('plans.self_serve_billing'),
            'pending' => $pending,
            'offer' => $payments->offer($organization),
            'driver' => app(PaymentGatewayManager::class)->active()?->driver(),
            'instructions' => $this->manualInstructions($pending),
            'contactEmail' => $this->contactEmail(),
        ];
    }

    /** Zahtjev za uplatu: rucni driver izdaje nalog sa uputstvom; kartice vode na hostovanu stranicu procesora. */
    public function requestPayment(): void
    {
        abort_unless(self::canAccess(), 403);
        $organization = Organization::query()->findOrFail(app(TenantContext::class)->id());

        try {
            $payment = app(SubscriptionPayments::class)->request($organization, auth()->id() === null ? null : (string) auth()->id());
            DB::table('access_audit_logs')->insert([
                'actor_user_id' => auth()->id(), 'acting_organization_id' => $organization->id, 'action' => 'subscription_payment.requested',
                'resource_type' => 'subscription_payment', 'resource_id' => $payment->id,
            ]);
        } catch (PaymentGatewayException $e) {
            $this->notifyUnavailable($e);

            return;
        }

        if ($payment->driver === 'manual') {
            Notification::make()->title(__('subscription.pay.issued'))->body(__('subscription.pay.issued_body'))->success()->send();

            return;
        }

        $this->continuePayment();
    }

    /** Nastavak karticnog placanja za otvoren nalog (nova sesija kod procesora). */
    public function continuePayment(): void
    {
        abort_unless(self::canAccess(), 403);
        $payment = SubscriptionPayment::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('status', SubscriptionPayment::PENDING)->first();

        if ($payment === null || $payment->driver === 'manual') {
            return;
        }

        try {
            $session = app(SubscriptionPayments::class)->checkout($payment, $this->checkoutContext($payment->driver));
        } catch (PaymentGatewayException $e) {
            $this->notifyUnavailable($e);

            return;
        }

        if ($session->type === CheckoutSession::REDIRECT && $session->url !== null) {
            $this->redirect($session->url);

            return;
        }
        if ($session->type === CheckoutSession::FORM && $session->url !== null) {
            $this->cardForm = ['action' => $session->url, 'fields' => $session->fields];
        }
    }

    /** @return array<string, string>|null */
    private function manualInstructions(?SubscriptionPayment $payment): ?array
    {
        $gateway = app(PaymentGatewayManager::class)->lookup('manual');
        if ($payment === null || $payment->driver !== 'manual' || $gateway === null) {
            return null;
        }

        try {
            return $gateway->createCheckout($payment, $this->checkoutContext('manual'))->instructions;
        } catch (PaymentGatewayException) {
            return null;
        }
    }

    private function checkoutContext(string $driver): CheckoutContext
    {
        $organization = Organization::query()->find(app(TenantContext::class)->id());

        return new CheckoutContext(
            successUrl: self::getUrl(), cancelUrl: self::getUrl(),
            callbackUrl: route('payments.subscription.webhook', ['driver' => $driver]),
            description: __('subscription.pay.purpose', ['school' => $organization?->public_name ?? '']),
            customerEmail: auth()->user()?->email,
            customerName: $organization?->public_name ?? 'Skola',
            locale: app()->getLocale(),
        );
    }

    private function contactEmail(): ?string
    {
        $email = config('payments.company.email');

        return is_string($email) && trim($email) !== '' ? trim($email) : null;
    }

    private function notifyUnavailable(PaymentGatewayException $e): void
    {
        // Korisniku nikad sirova greska provajdera; samo opsti tekst.
        $contact = $this->contactEmail();
        Notification::make()
            ->title(__('subscription.pay.unavailable_title'))
            ->body(__($e->reason === PaymentGatewayException::NOT_CONFIGURED_PRICE ? 'subscription.pay.no_price' : 'subscription.pay.unavailable').($contact !== null ? ' '.$contact : ''))
            ->danger()->send();
    }
}
