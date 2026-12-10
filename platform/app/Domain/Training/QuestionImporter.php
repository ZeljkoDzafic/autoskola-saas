<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * CSV uvoz pitanja u banku (T-23). Zaglavlje: area,question_text,explanation,option_a,option_b,option_c,option_d,correct
 * (correct = a-d; opcije c i d su opcione). Sve ili nista: ako ijedan red ne prolazi validaciju, ne uvozi se nista, a greske nose broj reda.
 * Banka mora imati naveden izvor (ne 'unspecified'); uvoz nikad ne postavlja tvrdnju o sluzbenosti.
 */
final class QuestionImporter
{
    public const int MAX_ROWS = 2000;

    public const int MAX_BYTES = 1_048_576;

    private const array HEADER = ['area', 'question_text', 'explanation', 'option_a', 'option_b', 'option_c', 'option_d', 'correct'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{imported: int, errors: list<array{line: int, key: string}>}
     */
    public function import(QuestionBank $bank, string $csv): array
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
        if ($header === false || array_map(static fn (?string $h): string => strtolower(trim((string) $h)), $header) !== self::HEADER) {
            fclose($handle);

            return ['imported' => 0, 'errors' => [['line' => 1, 'key' => 'header']]];
        }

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
            $cells = array_map(static fn (?string $c): string => trim((string) $c), array_pad($cells, count(self::HEADER), ''));
            $row = array_combine(self::HEADER, array_slice($cells, 0, count(self::HEADER)));
            $key = $this->validate($row);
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

        DB::transaction(function () use ($bank, $rows): void {
            foreach ($rows as $row) {
                $correctIndex = ord(strtolower($row['correct'])) - ord('a');
                $question = Question::create([
                    'organization_id' => $bank->organization_id, 'question_bank_id' => $bank->id, 'category' => $bank->category,
                    'area' => $row['area'], 'question_text' => $row['question_text'], 'correct_answer' => $this->option($row, $correctIndex),
                    'explanation' => $row['explanation'] !== '' ? $row['explanation'] : null,
                ]);
                foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $i => $column) {
                    if ($row[$column] === '') {
                        continue;
                    }
                    QuestionOption::create(['organization_id' => $bank->organization_id, 'question_id' => $question->id, 'option_text' => $row[$column], 'is_correct' => $i === $correctIndex, 'sort_order' => $i]);
                }
            }
        });

        $this->audit->record(new AuditEvent(
            action: 'question_bank.imported', resourceType: 'question_bank', resourceId: $bank->id,
            context: ['rows' => count($rows), 'source_type' => $bank->source_type, 'source_version' => $bank->source_version],
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null, actingOrganizationId: $bank->organization_id,
        ));
        $this->audit->flush();

        return ['imported' => count($rows), 'errors' => []];
    }

    /** @param array<string, string> $row */
    private function validate(array $row): ?string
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
        if (preg_match('/^[a-dA-D]$/', $row['correct']) !== 1) {
            return 'correct';
        }
        if ($this->option($row, ord(strtolower($row['correct'])) - ord('a')) === '') {
            return 'correct_empty';
        }

        return null;
    }

    /** @param array<string, string> $row */
    private function option(array $row, int $index): string
    {
        return $row[['option_a', 'option_b', 'option_c', 'option_d'][$index]];
    }
}
