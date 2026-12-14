<?php

declare(strict_types=1);

namespace App\Filament\Platform\Pages;

use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\SubscriptionPayments as Payments;
use App\Domain\Platform\Operations;
use App\Models\SubscriptionPayment;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Uplate pretplata skola (docs/PAYMENTS.md). Samo platformski admin. "Označi plaćeno" potvrđuje rucnu uplatu (uplatnica/virman),
 * aktivira pretplatu skole kroz App\Domain\Payments\SubscriptionPayments i upisuje audit zapis; nema druge izmjene statusa iz panela.
 */
final class SubscriptionPayments extends Page
{
    protected static ?string $slug = 'uplate-pretplata';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected string $view = 'filament.platform.subscription-payments';

    /** @var array<string, string> napomena po id-u naloga */
    public array $notes = [];

    public static function canAccess(): bool
    {
        return Operations::allowed();
    }

    public static function getNavigationLabel(): string
    {
        return __('subscription.pay.admin.title');
    }

    public function getTitle(): string
    {
        return __('subscription.pay.admin.title');
    }

    public function markPaid(string $paymentId): void
    {
        abort_unless(self::canAccess(), 403);
        $payment = app(Operations::class)->run(fn (): ?SubscriptionPayment => SubscriptionPayment::query()->find($paymentId));
        abort_if($payment === null, 404);
        $note = trim($this->notes[$paymentId] ?? '');

        try {
            $changed = app(Payments::class)->confirmManually($payment, (string) auth()->id(), $note === '' ? null : mb_substr($note, 0, 500));
        } catch (PaymentGatewayException) {
            Notification::make()->title(__('subscription.pay.admin.failed'))->danger()->send();

            return;
        }

        unset($this->notes[$paymentId]);
        Notification::make()->title(__($changed ? 'subscription.pay.admin.done' : 'subscription.pay.admin.already'))->success()->send();
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        return ['payments' => app(Operations::class)->run(fn () => DB::table('subscription_payments as p')
            ->join('organizations as o', 'o.id', '=', 'p.organization_id')
            ->orderByRaw("case p.status when 'pending' then 0 else 1 end")->orderByDesc('p.created_at')->limit(200)
            ->get(['p.id', 'p.driver', 'p.status', 'p.amount_minor', 'p.currency', 'p.reference_number', 'p.due_on', 'p.paid_at', 'p.created_at', 'o.public_name']))];
    }
}
