<?php

declare(strict_types=1);

namespace App\Domain\Billing\Installments;

use App\Domain\Messaging\StudentMessenger;
use App\Models\Student;
use App\Support\Cast;
use Carbon\CarbonImmutable;

/**
 * Podsjetnici na rate i dospjele uplate. Poruka je neutralna (datum i link ka pregledu racuna; bez iznosa, broja racuna i detalja), jer se
 * prikazuje na zakljucanom ekranu. Ide kroz StudentMessenger, dakle samo kroz ukljucene kanale i uz pristanke; radi i bez online placanja.
 * Prije dospijeca: jedna poruka po stavci za najmanji prozor (config reminders.installments.before_days);
 * poslije: jedna poruka za najveci dostignuti prozor (overdue_after_days), do overdue_notice_max_days kasnjenja, pa staje.
 * Idempotentno: dedupe_key = stavka + datum + prozor. Primalac je polaznik (slanje skrbniku maloljetnika nije izvedeno, vidi plan).
 */
final class InstallmentReminders
{
    public function __construct(private readonly OverdueReport $report, private readonly StudentMessenger $messenger) {}

    public function sendDue(string $organizationId, CarbonImmutable $now): int
    {
        $today = $now->setTimezone(config()->string('app.timezone'))->startOfDay();
        $before = $this->windows('before_days');
        $after = $this->windows('overdue_after_days');
        $maxDays = Cast::config('reminders.installments.overdue_notice_max_days', 30);
        $students = [];
        $sent = 0;

        foreach ($this->report->items($organizationId, $today) as $item) {
            [$template, $window] = $item['days_overdue'] >= 1
                ? ['installment_overdue', $item['days_overdue'] <= $maxDays ? $this->largestAtMost($after, $item['days_overdue']) : null]
                : ['installment_due', $this->smallestAtLeast($before, $item['days_left'])];
            if ($window === null) {
                continue;
            }
            $student = $students[$item['student_id']] ??= Student::query()->where('organization_id', $organizationId)->find($item['student_id']);
            if ($student === null) {
                continue;
            }
            $sent += (int) $this->messenger->send(
                $student, $template, ['date' => $item['due_on']->format('d.m.Y.'), 'url' => route('student.invoices.index')],
                // dedupe_key je varchar(120): hash stavke (racun + rata + datum + vrsta + prozor).
                'installment:'.sha1($item['invoice_id'].'|'.$item['ref'].'|'.$item['due_on']->toDateString().'|'.$template.'|'.$window),
            );
        }

        return $sent;
    }

    /** @return list<int> rastuci prozori */
    private function windows(string $key): array
    {
        $values = Cast::configInts('reminders.installments.'.$key);
        sort($values);

        return $values;
    }

    /** @param list<int> $windows */
    private function smallestAtLeast(array $windows, int $left): ?int
    {
        foreach ($windows as $window) {
            if ($left <= $window) {
                return $window;
            }
        }

        return null;
    }

    /** @param list<int> $windows */
    private function largestAtMost(array $windows, int $overdue): ?int
    {
        $found = null;
        foreach ($windows as $window) {
            if ($overdue >= $window) {
                $found = $window;
            }
        }

        return $found;
    }
}
