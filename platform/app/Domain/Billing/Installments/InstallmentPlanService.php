<?php

declare(strict_types=1);

namespace App\Domain\Billing\Installments;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Plan placanja na rate. Iznos fakture se dijeli na N rata (ostatak od zaokruzivanja ide u zadnju),
 * a rok svake sljedece rate je mjesec dana nakon prethodne. Placenost rata se izvodi iz potvrdjenih
 * uplata na fakturi, redom od prve rate (FIFO).
 */
final class InstallmentPlanService
{
    public const int MAX_INSTALLMENTS = 24;

    /**
     * @param  numeric-string  $total
     * @return list<array{position: int, due_on: CarbonImmutable, amount: numeric-string}>
     */
    public static function split(string $total, int $count, CarbonImmutable $firstDue): array
    {
        if ($count < 2 || $count > self::MAX_INSTALLMENTS) {
            throw new InvalidArgumentException('Broj rata mora biti izmedju 2 i '.self::MAX_INSTALLMENTS.'.');
        }

        if (bccomp($total, '0', 2) <= 0) {
            throw new InvalidArgumentException('Iznos fakture mora biti veci od nule.');
        }

        $base = bcdiv($total, (string) $count, 2);
        $remainder = bcsub($total, bcmul($base, (string) $count, 2), 2);
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $amount = $i === $count ? bcadd($base, $remainder, 2) : $base;

            if (bccomp($amount, '0', 2) <= 0) {
                throw new InvalidArgumentException('Iznos je premali za zadani broj rata.');
            }

            $rows[] = ['position' => $i, 'due_on' => $firstDue->addMonthsNoOverflow($i - 1), 'amount' => $amount];
        }

        return $rows;
    }

    /**
     * Kreira plan za fakturu bez postojeceg plana.
     *
     * @return list<InvoiceInstallment>
     */
    public function create(Invoice $invoice, int $count, CarbonImmutable $firstDue): array
    {
        return DB::transaction(function () use ($invoice, $count, $firstDue): array {
            $locked = Invoice::query()
                ->where('organization_id', $invoice->organization_id)
                ->lockForUpdate()->findOrFail($invoice->getKey());

            $exists = InvoiceInstallment::query()
                ->where('organization_id', $locked->organization_id)
                ->where('invoice_id', $locked->id)->exists();

            if ($exists) {
                throw new InvalidArgumentException('Faktura vec ima plan rata.');
            }

            $created = [];
            foreach (self::split(self::money($locked->amount), $count, $firstDue) as $row) {
                $created[] = InvoiceInstallment::create($row + [
                    'organization_id' => $locked->organization_id,
                    'invoice_id' => $locked->id,
                ]);
            }

            return $created;
        });
    }

    /**
     * Stanje rata: potvrdjene uplate se rasporedjuju redom od prve rate.
     *
     * @return list<array{position: int, due_on: CarbonImmutable, amount: numeric-string, paid: numeric-string, status: 'paid'|'partial'|'overdue'|'open'}>
     */
    public function status(Invoice $invoice, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $remaining = self::money($invoice->payments()
            ->where('organization_id', $invoice->organization_id)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->sum('amount'));

        $result = [];
        $installments = InvoiceInstallment::query()
            ->where('organization_id', $invoice->organization_id)
            ->where('invoice_id', $invoice->id)
            ->orderBy('position')->get();

        foreach ($installments as $installment) {
            $amount = self::money($installment->amount);
            $paid = bccomp($remaining, $amount, 2) >= 0 ? $amount : $remaining;
            $remaining = bcsub($remaining, $paid, 2);

            $status = match (true) {
                bccomp($paid, $amount, 2) === 0 => 'paid',
                $installment->due_on->lt($today) => 'overdue',
                bccomp($paid, '0', 2) > 0 => 'partial',
                default => 'open',
            };

            $result[] = ['position' => $installment->position, 'due_on' => $installment->due_on, 'amount' => $amount, 'paid' => $paid, 'status' => $status];
        }

        return $result;
    }

    /** @return numeric-string */
    public static function money(mixed $value): string
    {
        /** @var numeric-string $normalized */
        $normalized = is_numeric($value) && is_finite((float) $value) ? number_format((float) $value, 2, '.', '') : '0.00';

        return $normalized;
    }
}
