<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\QuestionImporter;
use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Database\QueryException;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class QuestionBankSourceTest extends DatabaseTestCase
{
    use BuildsSchool;

    private const string HEADER = "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\n";

    private function bank(array $attrs = []): QuestionBank
    {
        $this->school();

        return QuestionBank::create($attrs + [
            'organization_id' => $this->org->id, 'name' => 'B', 'category' => 'B', 'is_active' => true,
            'source_type' => 'licensed', 'source_name' => 'Izdavac X', 'license_name' => 'Ugovor 12/2026', 'source_version' => '2026.1',
        ]);
    }

    public function test_existing_style_bank_is_unspecified_and_labelled_as_such(): void
    {
        $this->school();
        $bank = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'Stara', 'category' => 'B']);

        $this->assertFalse($bank->hasDeclaredSource());
        $this->assertSame(__('questionbank.source.unspecified'), $bank->sourceLabel());
    }

    public function test_declared_source_requires_name_and_license_for_non_own_sources(): void
    {
        $this->school();
        $this->expectException(QueryException::class);
        QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'X', 'category' => 'B', 'source_type' => 'licensed', 'source_name' => 'Izdavac']);
    }

    public function test_label_mentions_source_license_and_version_but_never_official(): void
    {
        $label = $this->bank()->sourceLabel();

        $this->assertStringContainsString('Izdavac X', $label);
        $this->assertStringContainsString('Ugovor 12/2026', $label);
        $this->assertStringContainsString('2026.1', $label);
        foreach (['sr', 'bs', 'hr', 'sl', 'mk', 'en'] as $locale) {
            $this->assertStringNotContainsStringIgnoringCase('službena pitanja', __('questionbank.source.label', [], $locale));
        }
    }

    public function test_import_creates_questions_with_options_and_audits(): void
    {
        $bank = $this->bank();
        $csv = self::HEADER."Znakovi,\"Sta znaci znak, stop?\",Obavezno stati,Stati,Voziti,,,a\nPrvenstvo,Ko ima prvenstvo?,,Desni,Lijevi,Nijedan,,c\n";

        $result = app(QuestionImporter::class)->import($bank, $csv);

        $this->assertSame(['imported' => 2, 'errors' => []], $result);
        $this->assertSame(2, Question::query()->where('question_bank_id', $bank->id)->count());
        $question = Question::query()->where('area', 'Znakovi')->with('options')->firstOrFail();
        $this->assertSame('Stati', $question->correct_answer);
        $this->assertSame(['Stati'], $question->options->where('is_correct', true)->pluck('option_text')->all());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'question_bank.imported', 'resource_id' => $bank->id]);
    }

    public function test_import_is_all_or_nothing_with_line_numbers(): void
    {
        $bank = $this->bank();
        $csv = self::HEADER."A,Pitanje 1,,x,y,,,a\nA,Pitanje 2,,x,,,,a\nA,Pitanje 3,,x,y,,,z\n";

        $result = app(QuestionImporter::class)->import($bank, $csv);

        $this->assertSame(0, $result['imported']);
        $this->assertSame([['line' => 3, 'key' => 'options_min'], ['line' => 4, 'key' => 'correct']], $result['errors']);
        $this->assertSame(0, Question::query()->count());
    }

    public function test_import_refuses_bank_without_source_and_bad_header(): void
    {
        $this->school();
        $unspecified = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'S', 'category' => 'B']);
        $importer = app(QuestionImporter::class);

        $this->assertSame('source_missing', $importer->import($unspecified, self::HEADER."A,B,,x,y,,,a\n")['errors'][0]['key']);
        $this->assertSame('header', $importer->import($this->bank(), "foo,bar\n1,2\n")['errors'][0]['key']);
    }
}
