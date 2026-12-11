<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV izvoz racuna ili uplata skole za godinu (za knjigovodstvo). Samo uz pravo citanja naplate; svaki izvoz se biljezi u auditu.
 * Ne sadrzi JMBG ni kontakt podatke polaznika, samo ime, iznos i status.
 */
final class ExportFinance
{
    public function __invoke(Request $request, string $kind): StreamedResponse
    {
        abort_unless(in_array($kind, ['invoices', 'payments'], true), 404);
        Gate::authorize('viewAny', $kind === 'invoices' ? Invoice::class : Payment::class);

        $validated = $request->validate(['year' => ['nullable', 'integer', 'min:1900', 'max:2100']]);
        $year = is_numeric($validated['year'] ?? null) ? (int) $validated['year'] : today()->year;
        $organizationId = (string) app(TenantContext::class)->id();
        $from = CarbonImmutable::create($year, 1, 1)?->startOfDay() ?? CarbonImmutable::today();

        $file = tmpfile();
        abort_if($file === false, 500);
        fwrite($file, "\xEF\xBB\xBF");

        $count = $kind === 'invoices' ? $this->invoices($file, $organizationId, $from) : $this->payments($file, $organizationId, $from);

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $request->user()?->id, 'acting_organization_id' => $organizationId, 'action' => 'finance.exported',
            'resource_type' => $kind, 'context' => json_encode(['year' => $year, 'rows' => $count], JSON_THROW_ON_ERROR),
        ]);

        return response()->streamDownload(static function () use ($file): void {
            rewind($file);
            fpassthru($file);
            fclose($file);
        }, "{$kind}-{$year}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** @param resource $file */
    private function invoices($file, string $organizationId, CarbonImmutable $from): int
    {
        fputcsv($file, [__('finance.number'), __('finance.student'), __('finance.status'), __('finance.issued_on'), __('finance.due_on'),
            __('finance.amount'), __('finance.currency'), __('finance.paid')], escape: '');
        $paid = DB::table('payments')->where('organization_id', $organizationId)->where('payment_status', 'paid')
            ->groupBy('invoice_id')->selectRaw('invoice_id, sum(amount) as total');

        $count = 0;
        $rows = DB::table('invoices')
            ->join('students', fn (JoinClause $j) => $j->on('students.id', '=', 'invoices.student_id')->on('students.organization_id', '=', 'invoices.organization_id'))
            ->leftJoinSub($paid, 'p', 'p.invoice_id', '=', 'invoices.id')
            ->where('invoices.organization_id', $organizationId)->where('invoices.issued_on', '>=', $from)->where('invoices.issued_on', '<', $from->addYear())
            ->orderBy('invoices.issued_on')->orderBy('invoices.invoice_number')
            ->select(['invoices.invoice_number', 'students.first_name', 'students.last_name', 'invoices.invoice_status', 'invoices.issued_on', 'invoices.due_on', 'invoices.amount', 'invoices.currency', 'p.total'])
            ->cursor();
        foreach ($rows as $r) {
            fputcsv($file, [$this->cell($r->invoice_number), $this->cell(trim($this->str($r, 'first_name').' '.$this->str($r, 'last_name'))), $this->cell($r->invoice_status),
                $this->date($r->issued_on), $this->date($r->due_on), number_format($this->num($r, 'amount'), 2, '.', ''), $this->cell($r->currency),
                number_format($this->num($r, 'total'), 2, '.', '')], escape: '');
            $count++;
        }

        return $count;
    }

    /** @param resource $file */
    private function payments($file, string $organizationId, CarbonImmutable $from): int
    {
        fputcsv($file, [__('finance.paid_on'), __('finance.number'), __('finance.student'), __('finance.status'), __('finance.amount'), __('finance.currency'), __('finance.reference')], escape: '');
        $count = 0;
        $rows = DB::table('payments')
            ->join('invoices', fn (JoinClause $j) => $j->on('invoices.id', '=', 'payments.invoice_id')->on('invoices.organization_id', '=', 'payments.organization_id'))
            ->join('students', fn (JoinClause $j) => $j->on('students.id', '=', 'invoices.student_id')->on('students.organization_id', '=', 'invoices.organization_id'))
            ->where('payments.organization_id', $organizationId)->where('payments.paid_on', '>=', $from)->where('payments.paid_on', '<', $from->addYear())
            ->orderBy('payments.paid_on')->orderBy('payments.id')
            ->select(['payments.paid_on', 'invoices.invoice_number', 'students.first_name', 'students.last_name', 'payments.payment_status', 'payments.amount', 'invoices.currency', 'payments.reference'])
            ->cursor();
        foreach ($rows as $r) {
            fputcsv($file, [$this->date($r->paid_on), $this->cell($r->invoice_number), $this->cell(trim($this->str($r, 'first_name').' '.$this->str($r, 'last_name'))), $this->cell($r->payment_status),
                number_format($this->num($r, 'amount'), 2, '.', ''), $this->cell($r->currency), $this->cell($r->reference)], escape: '');
            $count++;
        }

        return $count;
    }

    private function num(object $row, string $key): float
    {
        $value = $row->{$key} ?? null;

        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function str(object $row, string $key): string
    {
        $value = $row->{$key} ?? null;

        return is_scalar($value) ? (string) $value : '';
    }

    private function date(mixed $value): string
    {
        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value)->toDateString() : '';
    }

    private function cell(mixed $text): string
    {
        $text = is_scalar($text) ? (string) $text : '';

        return preg_match('/^[\s\x00]*[=+@-]|^[\t\r\n]/u', $text) === 1 ? "'".$text : $text;
    }
}
