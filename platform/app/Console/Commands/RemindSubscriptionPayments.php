<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Payments\SubscriptionPayments;
use App\Mail\SubscriptionPaymentReminder;
use App\Models\SubscriptionPayment;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Podsjetnik za otvorene RUCNE naloge za uplatu pretplate (rok istice uskoro ili je istekao), vlasnicima/adminima skole, najvise
 * jednom dnevno po nalogu. Ne mijenja status pretplate.
 */
final class RemindSubscriptionPayments extends Command
{
    protected $signature = 'payments:remind-subscriptions';

    protected $description = 'E-mail school owners/admins about open manual subscription payment orders that are due soon or overdue';

    public function handle(SubscriptionPayments $payments): int
    {
        $sent = $payments->remindDue(function (SubscriptionPayment $payment): void {
            $recipients = DB::table('organization_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.organization_id', $payment->organization_id)->whereIn('m.role', ['owner', 'admin'])
                ->where('m.active_from', '<=', today())->where(fn (Builder $q) => $q->whereNull('m.active_until')->orWhere('m.active_until', '>=', today()))
                ->whereNotNull('u.email')->get(['u.email', 'u.locale'])->unique('email');

            foreach ($recipients as $recipient) {
                Mail::to($recipient->email)->send(new SubscriptionPaymentReminder($payment, is_string($recipient->locale) && $recipient->locale !== '' ? $recipient->locale : config()->string('app.locale')));
            }
        });

        $this->info("Podsjetnika: {$sent}");

        return self::SUCCESS;
    }
}
