<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Training\QuestionImporter;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionImportBatch;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Uvozi seed fajl (CSV ili JSON) kroz postojeci QuestionImporter u jednu seriju; seriju skida admin akcija "Skini seriju". */
final class ImportQuestionSeed extends Command
{
    protected $signature = 'questions:import-seed {path : Putanja do CSV ili JSON fajla} {--bank= : ID banke pitanja} {--label=Seed : Naziv serije} {--draft : Pitanja ostaju neobjavljena (cekaju strucni pregled) dok se ne odobre}';

    protected $description = 'Uvozi seed fajl pitanja u banku kao jednu seriju uvoza (sve ili nista)';

    public function handle(QuestionImporter $importer, TenantContext $tenant, SetsPostgresTenantVariable $postgres): int
    {
        $path = (string) $this->argument('path');
        $contents = is_file($path) ? file_get_contents($path) : false;
        if ($contents === false) {
            $this->error('Fajl nije citljiv.');

            return self::FAILURE;
        }
        $bank = QuestionBank::query()->withoutGlobalScopes()->whereKey((string) $this->option('bank'))->first();
        if ($bank === null) {
            $this->error('Banka pitanja nije pronadjena (--bank).');

            return self::FAILURE;
        }
        $json = str_ends_with(strtolower($path), '.json');
        $label = (string) $this->option('label');

        $draft = (bool) $this->option('draft');
        $result = $tenant->runFor($bank->organization_id, fn (): array => DB::transaction(function () use ($bank, $postgres, $importer, $json, $contents, $label, $draft): array {
            $postgres->set($bank->organization_id);
            $result = $json ? $importer->importJson($bank, $contents, $label) : $importer->import($bank, $contents, $label);
            if ($draft && $result['errors'] === []) {
                $batch = QuestionImportBatch::query()->where('question_bank_id', $bank->id)->where('label', mb_substr($label, 0, 120))->latest('created_at')->firstOrFail();
                Question::query()->where('import_batch_id', $batch->id)->update(['is_published' => false]);
            }

            return $result;
        }));

        foreach ($result['errors'] as $error) {
            $this->error(sprintf('Red %d: %s', $error['line'], $error['key']));
        }
        if ($result['errors'] !== []) {
            return self::FAILURE;
        }
        $this->info('Uvezeno pitanja: '.$result['imported']);

        return self::SUCCESS;
    }
}
