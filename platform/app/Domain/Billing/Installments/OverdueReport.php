<?php

declare(strict_types=1);

namespace App\Domain\Billing\Installments;

use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Dospjela dugovanja: za racune sa planom rata dospjela je svaka neplacena rata ciji je rok prosao (uplate se rasporedjuju redom, kao u
 * InstallmentPlanService::status); za racun bez rata dospjel je preostali iznos kad je due_on prosao. Stanje je izvedeno iz datuma i uplata,
 * ne iz invoice_status (koji moze zaostati). Draft, placeni i otkazani racuni se ne racunaju.
 */
final class OverdueReport
{
    public const array OPEN_STATUSES = ['issued', 'overdue'];

    /**
     * Neplacene dospjele stavke za podsjetnike: jedna stavka po rati (ili po racunu bez rata).
     *
     * @return list<array{student_id: string, invoice_id: string, ref: string, due_on: CarbonImmutable, outstanding: numeric-string, currency: string, days_overdue: int, days_left: int}>
     */
    public function items(string $organizationId, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $invoices = Invoice::query()->where('organization_id', $organizationId)->whereIn('invoice_status', self::OPEN_STATUSES)->get();
        $plans = InvoiceInstallment::query()->where('organization_id', $organizationId)->whereIn('invoice_id', $invoices->pluck('id'))
            ->orderBy('invoice_id')->orderBy('position')->get()->groupBy('invoice_id');
        $paid = DB::table('payments')->where('organization_id', $organizationId)->where('payment_status', 'paid')
            ->whereIn('invoice_id', $invoices->pluck('id'))->groupBy('invoice_id')->selectRaw('invoice_id, sum(amount) as total')->pluck('total', 'invoice_id');

        $items = [];
        foreach ($invoices as $invoice) {
            $remaining = InstallmentPlanService::money($paid[$invoice->id] ?? 0);
            $currency = (string) ($invoice->currency ?? '');
            $installments = $plans->get($invoice->id);

            if ($installments === null || $installments->isEmpty()) {
                $outstanding = bcsub(InstallmentPlanService::money($invoice->amount), $remaining, 2);
                if ($invoice->due_on !== null && bccomp($outstanding, '0', 2) > 0) {
                    $due = CarbonImmutable::parse($invoice->due_on->toDateString());
                    $items[] = $this->item($invoice, 'invoice', $due, $outstanding, $currency, $today);
                }

                continue;
            }

            foreach ($installments as $installment) {
                $amount = InstallmentPlanService::money($installment->amount);
                $covered = bccomp($remaining, $amount, 2) >= 0 ? $amount : $remaining;
                $remaining = bcsub($remaining, $covered, 2);
                $outstanding = bcsub($amount, $covered, 2);
                if (bccomp($outstanding, '0', 2) > 0) {
                    $items[] = $this->item($invoice, 'installment:'.$installment->id, CarbonImmutable::parse($installment->due_on->toDateString()), $outstanding, $currency, $today);
                }
            }
        }

        return $items;
    }

    /**
     * Pregled po polazniku: zbir dospjelog po valuti, broj dospjelih stavki i najstarije kasnjenje (dana).
     *
     * @return list<array{student_id: string, name: string, items: int, oldest_days: int, totals: array<string, numeric-string>}>
     */
    public function byStudent(string $organizationId, ?CarbonImmutable $today = null): array
    {
        /** @var array<string, array{student_id: string, name: string, items: int, oldest_days: int, totals: array<string, numeric-string>}> $rows */
        $rows = [];
        foreach ($this->items($organizationId, $today) as $item) {
            if ($item['days_overdue'] < 1) {
                continue;
            }
            $row = $rows[$item['student_id']] ?? ['student_id' => $item['student_id'], 'name' => '', 'items' => 0, 'oldest_days' => 0, 'totals' => []];
            $row['items']++;
            $row['oldest_days'] = max($row['oldest_days'], $item['days_overdue']);
            $row['totals'][$item['currency']] = bcadd($row['totals'][$item['currency']] ?? '0.00', $item['outstanding'], 2);
            $rows[$item['student_id']] = $row;
        }
        if ($rows === []) {
            return [];
        }

        $names = DB::table('students')->where('organization_id', $organizationId)->whereIn('id', array_keys($rows))
            ->selectRaw("id, trim(first_name || ' ' || last_name) as name")->pluck('name', 'id');
        foreach ($rows as $id => $row) {
            $rows[$id]['name'] = Cast::str($names[$id] ?? '-');
        }
        $list = array_values($rows);
        usort($list, static fn (array $a, array $b): int => $b['oldest_days'] <=> $a['oldest_days']);

        return $list;
    }

    /**
     * @param  numeric-string  $outstanding
     * @return array{student_id: string, invoice_id: string, ref: string, due_on: CarbonImmutable, outstanding: numeric-string, currency: string, days_overdue: int, days_left: int}
     */
    private function item(Invoice $invoice, string $ref, CarbonImmutable $due, string $outstanding, string $currency, CarbonImmutable $today): array
    {
        $days = (int) $due->diffInDays($today, false);

        return [
            'student_id' => $invoice->student_id, 'invoice_id' => $invoice->id, 'ref' => $ref, 'due_on' => $due, 'outstanding' => $outstanding,
            'currency' => $currency, 'days_overdue' => $days, 'days_left' => -$days,
        ];
    }
}
