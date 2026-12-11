<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Training\QuestionImporter;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionImportBatch;
use App\Support\SafeSvg;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Uvozi seed fajl (CSV ili JSON) kroz postojeci QuestionImporter u jednu seriju; seriju skida admin akcija "Skini seriju". */
final class ImportQuestionSeed extends Command
{
    protected $signature = 'questions:import-seed {path : Putanja do CSV ili JSON fajla} {--bank= : ID banke pitanja} {--label=Seed : Naziv serije} {--draft : Pitanja ostaju neobjavljena (cekaju strucni pregled) dok se ne odobre} {--images= : Direktorij sa slikama pitanja (zadano: images/ pored seed fajla, ako postoji)} {--organization= : ID autoskole banke; obavezno u produkciji, gdje RLS bez konteksta skriva banku}';

    protected $description = 'Uvozi seed fajl pitanja u banku kao jednu seriju uvoza (sve ili nista)';

    public function handle(QuestionImporter $importer, TenantContext $tenant, SetsPostgresTenantVariable $postgres): int
    {
        $path = (string) $this->argument('path');
        $contents = is_file($path) ? file_get_contents($path) : false;
        if ($contents === false) {
            $this->error('Fajl nije citljiv.');

            return self::FAILURE;
        }
        $find = fn (): ?QuestionBank => QuestionBank::query()->withoutGlobalScopes()->whereKey((string) $this->option('bank'))->first();
        // Produkcijska uloga nema BYPASSRLS, a RLS je FORCE: bez postavljene organizacije banka je
        // nevidljiva i prije bilo kakvog uvoza. Sa --organization se kontekst postavlja odmah.
        $organization = $this->option('organization');
        $bank = is_string($organization) && $organization !== ''
            ? DB::transaction(function () use ($postgres, $organization, $find): ?QuestionBank {
                $postgres->set($organization);

                return $find();
            })
            : $find();
        if ($bank === null) {
            $this->error('Banka pitanja nije pronadjena (--bank). U produkciji dodaj i --organization=<ID autoskole>.');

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

            $result['images'] = $result['errors'] === []
                ? Question::query()->where('question_bank_id', $bank->id)->whereNotNull('image')->distinct()->orderBy('image')->pluck('image')->all()
                : [];

            return $result;
        }));

        foreach ($result['errors'] as $error) {
            $this->error(sprintf('Red %d: %s', $error['line'], $error['key']));
        }
        if ($result['errors'] !== []) {
            return self::FAILURE;
        }
        $this->info('Uvezeno pitanja: '.$result['imported']);
        $this->syncImages($path, array_values(array_filter($result['images'], is_string(...))));

        return self::SUCCESS;
    }

    /**
     * Kopira slike uz seed (images/ pored fajla ili --images) u direktorij koji aplikacija servira; kopiraju se samo sigurne SVG i PNG slike
     * navedene u seedu. Slika koje nema ni u izvoru ni na odredistu se prijavljuje upozorenjem (pitanje se prikazuje bez slike).
     *
     * @param  list<string>  $referenced
     */
    private function syncImages(string $seedPath, array $referenced): void
    {
        $configured = config('training.question_images_path');
        $target = is_string($configured) ? $configured : public_path('img/questions');
        $option = (string) $this->option('images');
        $source = $option !== '' ? $option : dirname($seedPath).'/images';
        $copied = 0;
        foreach ($referenced as $name) {
            $from = $source.'/'.$name;
            $to = $target.'/'.$name;
            if (is_file($from)) {
                $bytes = (string) file_get_contents($from);
                $safe = str_ends_with($name, '.svg') ? SafeSvg::isSafe($bytes) : str_starts_with($bytes, "\x89PNG");
                if (! $safe) {
                    $this->warn('Slika preskocena (nije sigurna): '.$name);

                    continue;
                }
                if (! is_dir($target)) {
                    mkdir($target, 0775, true);
                }
                file_put_contents($to, $bytes);
                $copied++;
            } elseif (! is_file($to)) {
                $this->warn('Slika nedostaje: '.$name);
            }
        }
        $this->info('Kopirano slika: '.$copied);
    }
}
