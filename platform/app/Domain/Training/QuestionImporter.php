<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionImportBatch;
use App\Models\QuestionOption;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * CSV/JSON uvoz pitanja u banku (T-23). CSV zaglavlje: area,question_text,explanation,option_a,option_b,option_c,option_d,correct
 * (correct = a-d, ili npr. a,c ako banka dozvoljava vise tacnih odgovora; opcije c i d su opcione), uz opcione kolone na kraju: image (ime vlastite slike, npr. stop.svg),
 * legal_review (true/false, interna oznaka) i points (tezina pitanja 1-5, vazi kad banka ima tezinsko bodovanje). JSON: {"questions": [{"area","question_text","explanation","options":[...],"correct":"a","image","legal_review"}]}.
 * Svaki uvoz je serija (`question_import_batches`) pa se moze skinuti iz objave grupno; verzija banke raste za 1. Sve ili nista: ako ijedan red ne prolazi validaciju, ne uvozi se nista, a greske nose broj reda.
 * Banka mora imati naveden izvor (ne 'unspecified'); uvoz nikad ne postavlja tvrdnju o sluzbenosti.
 */
final class QuestionImporter
{
    public const int MAX_ROWS = 2000;

    public const int MAX_BYTES = 1_048_576;

    public const array HEADER = ['area', 'question_text', 'explanation', 'option_a', 'option_b', 'option_c', 'option_d', 'correct'];

    public const array OPTIONAL = ['image', 'legal_review', 'points'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{imported: int, errors: list<array{line: int, key: string}>}
     */
    public function import(QuestionBank $bank, string $csv, ?string $label = null): array
    {
        if (! $bank->hasDeclaredSource()) {
            return ['imported' => 0, 'errors' => [['line' => 0, 'key' => 'source_missing']]];
        }
        if (strlen($csv) > self::MAX_BYTES) {
            return ['imported' => 0, 'errors' => [['line' => 0, 'key' => 'too_large']]];
        }

        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $handle = fopen('php://memory', 'w+');
        if ($handle === false) {
            return ['imported' => 0, 'errors' => [['line' => 0, 'key' => 'unreadable']]];
        }
        fwrite($handle, $csv);
        rewind($handle);

        $header = fgetcsv($handle, null, ',', '"', '');
        $header = $header === false ? [] : array_map(static fn (?string $h): string => strtolower(trim((string) $h)), $header);
        $extra = array_slice($header, count(self::HEADER));
        if (array_slice($header, 0, count(self::HEADER)) !== self::HEADER || array_diff($extra, self::OPTIONAL) !== [] || count($extra) !== count(array_unique($extra))) {
            fclose($handle);

            return ['imported' => 0, 'errors' => [['line' => 1, 'key' => 'header']]];
        }
        $columns = [...self::HEADER, ...$extra];

        $rows = [];
        $errors = [];
        $line = 1;
        while (($cells = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;
            if ($cells === [null]) {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = ['line' => $line, 'key' => 'too_many_rows'];
                break;
            }
            $cells = array_map(static fn (?string $c): string => trim((string) $c), array_pad($cells, count($columns), ''));
            $row = array_combine($columns, array_slice($cells, 0, count($columns)));
            $row += ['image' => '', 'legal_review' => '', 'points' => ''];
            $key = $this->validate($row, $bank);
            if ($key !== null) {
                $errors[] = ['line' => $line, 'key' => $key];

                continue;
            }
            $rows[] = $row;
        }
        fclose($handle);

        if ($errors !== [] || $rows === []) {
            return ['imported' => 0, 'errors' => $errors === [] ? [['line' => 0, 'key' => 'empty']] : $errors];
        }

        $actor = auth()->id() !== null ? (string) auth()->id() : null;
        $batch = DB::transaction(function () use ($bank, $rows, $label, $actor): QuestionImportBatch {
            $batch = QuestionImportBatch::create([
                'organization_id' => $bank->organization_id, 'question_bank_id' => $bank->id,
                'label' => mb_substr($label !== null && trim($label) !== '' ? trim($label) : now()->format('Y-m-d H:i'), 0, 120),
                'rows_imported' => count($rows), 'created_by' => $actor,
            ]);
            foreach ($rows as $row) {
                $correctIndexes = $this->correctIndexes($row['correct']);
                $question = Question::create([
                    'organization_id' => $bank->organization_id, 'question_bank_id' => $bank->id, 'category' => $bank->category,
                    'area' => $row['area'], 'question_text' => $row['question_text'], 'correct_answer' => implode('; ', array_map(fn (int $i): string => $this->option($row, $i), $correctIndexes)),
                    'points' => $row['points'] !== '' ? (int) $row['points'] : 1,
                    'explanation' => $row['explanation'] !== '' ? $row['explanation'] : null,
                    'image' => $row['image'] !== '' ? $row['image'] : null, 'import_batch_id' => $batch->id,
                    'legal_review' => in_array(strtolower($row['legal_review']), ['1', 'true', 'yes', 'da'], true),
                ]);
                foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $i => $column) {
                    if ($row[$column] === '') {
                        continue;
                    }
                    QuestionOption::create(['organization_id' => $bank->organization_id, 'question_id' => $question->id, 'option_text' => $row[$column], 'is_correct' => in_array($i, $correctIndexes, true), 'sort_order' => $i]);
                }
            }
            $bank->increment('version');

            return $batch;
        });

        $this->audit->record(new AuditEvent(
            action: 'question_bank.imported', resourceType: 'question_bank', resourceId: $bank->id,
            context: ['rows' => count($rows), 'source_type' => $bank->source_type, 'source_version' => $bank->source_version, 'batch' => $batch->id],
            actorUserId: $actor, actingOrganizationId: $bank->organization_id,
        ));
        $this->audit->flush();

        return ['imported' => count($rows), 'errors' => []];
    }

    /**
     * JSON uvoz (isti format kao izvoz): pretvara se u CSV redove pa prolazi istu validaciju, sve ili nista.
     *
     * @return array{imported: int, errors: list<array{line: int, key: string}>}
     */
    public function importJson(QuestionBank $bank, string $json, ?string $label = null): array
    {
        $data = json_decode($json, true);
        $items = is_array($data) && is_array($data['questions'] ?? null) ? $data['questions'] : null;
        if ($items === null || $items === []) {
            return ['imported' => 0, 'errors' => [['line' => 0, 'key' => 'empty']]];
        }
        $out = fopen('php://memory', 'w+');
        if ($out === false) {
            return ['imported' => 0, 'errors' => [['line' => 0, 'key' => 'unreadable']]];
        }
        fputcsv($out, [...self::HEADER, ...self::OPTIONAL], ',', '"', '');
        foreach ($items as $item) {
            $item = is_array($item) ? $item : [];
            $options = is_array($item['options'] ?? null) ? array_values($item['options']) : [];
            $cells = [
                $item['area'] ?? '', $item['question_text'] ?? '', $item['explanation'] ?? '',
                ...array_map(static fn (int $i): string => is_scalar($options[$i] ?? null) ? (string) $options[$i] : '', [0, 1, 2, 3]),
                is_array($item['correct'] ?? null) ? implode(',', array_map(static fn (mixed $c): string => is_scalar($c) ? (string) $c : '', $item['correct'])) : (is_scalar($item['correct'] ?? null) ? (string) $item['correct'] : ''), $item['image'] ?? '', ($item['legal_review'] ?? false) ? 'true' : 'false', $item['points'] ?? '',
            ];
            fputcsv($out, array_map(static fn (mixed $c): string => is_scalar($c) ? (string) $c : '', $cells), ',', '"', '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $this->import($bank, $csv, $label);
    }

    /** @param array<string, string> $row */
    private function validate(array $row, QuestionBank $bank): ?string
    {
        if ($row['area'] === '' || mb_strlen($row['area']) > 255) {
            return 'area';
        }
        if ($row['question_text'] === '' || mb_strlen($row['question_text']) > 4000) {
            return 'question_text';
        }
        if ($row['option_a'] === '' || $row['option_b'] === '') {
            return 'options_min';
        }
        foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $column) {
            if (mb_strlen($row[$column]) > 1000) {
                return 'option_length';
            }
        }
        if ($row['option_c'] === '' && $row['option_d'] !== '') {
            return 'options_gap';
        }
        if (mb_strlen($row['explanation']) > 4000) {
            return 'explanation';
        }
        if ($row['image'] !== '' && preg_match('/^[a-z0-9][a-z0-9_-]*\.(svg|png)$/', $row['image']) !== 1) {
            return 'image';
        }
        if ($row['legal_review'] !== '' && ! in_array(strtolower($row['legal_review']), ['0', '1', 'true', 'false', 'yes', 'no', 'da', 'ne'], true)) {
            return 'legal_review';
        }
        if ($row['points'] !== '' && preg_match('/^[1-5]$/', $row['points']) !== 1) {
            return 'points';
        }
        $pattern = $bank->allow_multiple_correct ? '/^[a-dA-D](,[a-dA-D]){0,3}$/' : '/^[a-dA-D]$/';
        $indexes = preg_match($pattern, $row['correct']) === 1 ? $this->correctIndexes($row['correct']) : [];
        if ($indexes === [] || count($indexes) !== count(array_unique($indexes))) {
            return 'correct';
        }
        foreach ($indexes as $index) {
            if ($this->option($row, $index) === '') {
                return 'correct_empty';
            }
        }

        return null;
    }

    /** @return list<int> indeksi opcija iz oznake tacnog odgovora ("a" ili "a,c") */
    private function correctIndexes(string $correct): array
    {
        return array_map(static fn (string $letter): int => ord(strtolower(trim($letter))) - ord('a'), explode(',', $correct));
    }

    /** @param array<string, string> $row */
    private function option(array $row, int $index): string
    {
        return $row[['option_a', 'option_b', 'option_c', 'option_d'][$index]];
    }
}
