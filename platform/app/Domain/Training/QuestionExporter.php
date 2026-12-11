<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use Illuminate\Database\Eloquent\Collection;

/**
 * Izvoz banke pitanja u isti CSV/JSON format koji prima `QuestionImporter` (okretanje ulaz-izlaz bez gubitka).
 * Izvoze se samo pitanja banke date skole; skinuta (nepublikovana) pitanja se izvoze tek kad se trazi `includeUnpublished`.
 * Formule u CSV-u se neutralisu (prefiks apostrofa) da tabela ne izvrsi sadrzaj kao formulu.
 */
final class QuestionExporter
{
    /** @return list<array{area: string, question_text: string, explanation: string, options: list<string>, correct: string, image: string, legal_review: bool, points: int}> */
    public function rows(QuestionBank $bank, bool $includeUnpublished = false): array
    {
        $questions = Question::query()->where('organization_id', $bank->organization_id)->where('question_bank_id', $bank->id)
            ->when(! $includeUnpublished, fn ($q) => $q->where('is_published', true))
            ->with(['options' => fn ($q) => $q->where('organization_id', $bank->organization_id)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('area')->orderBy('id')->get();

        $rows = [];
        foreach ($questions as $question) {
            /** @var Collection<int, QuestionOption> $loaded */
            $loaded = $question->options;
            $texts = [];
            $letters = [];
            foreach ($loaded->values() as $i => $option) {
                $texts[] = $option->option_text;
                if ($option->is_correct) {
                    $letters[] = chr(ord('a') + $i);
                }
            }
            $correct = implode(',', $letters);
            $rows[] = [
                'area' => $question->area, 'question_text' => $question->question_text, 'explanation' => $question->explanation ?? '',
                'options' => $texts, 'correct' => $correct, 'image' => $question->image ?? '', 'legal_review' => $question->legal_review, 'points' => $question->points,
            ];
        }

        return $rows;
    }

    public function csv(QuestionBank $bank, bool $includeUnpublished = false): string
    {
        $out = fopen('php://memory', 'w+');
        if ($out === false) {
            return '';
        }
        fputcsv($out, [...QuestionImporter::HEADER, ...QuestionImporter::OPTIONAL], ',', '"', '');
        foreach ($this->rows($bank, $includeUnpublished) as $row) {
            $options = array_pad($row['options'], 4, '');
            fputcsv($out, array_map(fn (string $cell): string => $this->safe($cell), [
                $row['area'], $row['question_text'], $row['explanation'], $options[0], $options[1], $options[2], $options[3],
                $row['correct'], $row['image'], $row['legal_review'] ? 'true' : 'false', (string) $row['points'],
            ]), ',', '"', '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    public function json(QuestionBank $bank, bool $includeUnpublished = false): string
    {
        return (string) json_encode([
            'format' => 'vozacka-questions/1', 'bank' => $bank->name, 'category' => $bank->category, 'version' => $bank->version,
            'source' => $bank->source_name, 'license' => $bank->license_name,
            'questions' => $this->rows($bank, $includeUnpublished),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function safe(string $cell): string
    {
        return $cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$cell : $cell;
    }
}
