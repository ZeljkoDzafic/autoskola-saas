<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Privacy\RetentionReport;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** B5: izvjestaj o zapisima starijim od preporucenog roka cuvanja. Samo citanje: nista se ne brise. */
final class ReviewRetention extends Command
{
    protected $signature = 'retention:review {--json : ispis kao JSON}';

    protected $description = 'Izvjestaj o zapisima starijim od roka cuvanja (bez brisanja).';

    public function handle(RetentionReport $report, AuditLogger $audit): int
    {
        $data = $report->build();
        DB::table('access_audit_logs')->insert([
            'action' => 'retention.reviewed', 'resource_type' => 'retention', 'result' => 'ok',
            'context' => json_encode(['schools' => count($data['schools']), 'global' => $data['global']], JSON_THROW_ON_ERROR),
        ]);
        $audit->flush();

        if ($this->option('json')) {
            $this->line(json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }
        $this->info('Nista se ne brise; ovo je samo pregled. Rokovi su placeholderi (pravno nepotvrdjeno).');
        $this->table(['Skola', ...array_keys($data['classes'] === [] ? [] : array_diff_key($data['classes'], ['account_requests' => 1]))], array_map(
            fn (array $s): array => [$s['name'], ...array_values($s['counts'])], $data['schools'],
        ));
        $this->line('Globalno: '.json_encode($data['global']));

        return self::SUCCESS;
    }
}
