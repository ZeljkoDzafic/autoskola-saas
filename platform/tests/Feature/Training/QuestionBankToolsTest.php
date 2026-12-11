<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\QuestionExporter;
use App\Domain\Training\QuestionImporter;
use App\Domain\Training\QuestionPublication;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionImportBatch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/** Uvoz/izvoz (CSV i JSON), serije uvoza, verzija banke i brzo skidanje pitanja. Test podaci su izmisljeni primjeri, ne stvarna pitanja. */
final class QuestionBankToolsTest extends DatabaseTestCase
{
    use BuildsSchool;

    private const string HEADER = "area,question_text,explanation,option_a,option_b,option_c,option_d,correct,image,legal_review\n";

    private function bank(): QuestionBank
    {
        $this->school();

        return QuestionBank::create([
            'organization_id' => $this->org->id, 'name' => 'Primjer', 'category' => 'B', 'source_type' => 'school_own', 'source_name' => 'Skola',
        ]);
    }

    public function test_extended_csv_import_sets_image_review_flag_batch_and_bumps_version(): void
    {
        $bank = $this->bank();
        $csv = self::HEADER."Znakovi,Pitanje A?,Objasnjenje,Da,Ne,,,a,stop-primjer.svg,true\nPropisi,Pitanje B?,,Da,Ne,,,b,,false\n";

        $result = app(QuestionImporter::class)->import($bank, $csv, 'Serija 1');

        $this->assertSame(['imported' => 2, 'errors' => []], $result);
        $batch = QuestionImportBatch::query()->sole();
        $this->assertSame('Serija 1', $batch->label);
        $this->assertSame(2, $batch->rows_imported);
        $this->assertSame(2, $bank->refresh()->version);
        $a = Question::query()->where('area', 'Znakovi')->sole();
        $this->assertSame('stop-primjer.svg', $a->image);
        $this->assertTrue($a->legal_review);
        $this->assertTrue($a->is_published);
        $this->assertSame($batch->id, $a->import_batch_id);
        $this->assertFalse(Question::query()->where('area', 'Propisi')->sole()->legal_review);
    }

    public function test_import_rejects_bad_image_names_and_unknown_columns_without_writing(): void
    {
        $bank = $this->bank();
        $importer = app(QuestionImporter::class);

        $bad = $importer->import($bank, self::HEADER."A,P,,x,y,,,a,../evil.svg,\n");
        $this->assertSame([['line' => 2, 'key' => 'image']], $bad['errors']);
        $flag = $importer->import($bank, self::HEADER."A,P,,x,y,,,a,,maybe\n");
        $this->assertSame([['line' => 2, 'key' => 'legal_review']], $flag['errors']);
        $header = $importer->import($bank, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct,hack\nA,P,,x,y,,,a,1\n");
        $this->assertSame([['line' => 1, 'key' => 'header']], $header['errors']);
        $this->assertSame(0, Question::query()->count());
        $this->assertSame(0, QuestionImportBatch::query()->count());
    }

    public function test_the_original_eight_column_csv_still_imports(): void
    {
        $bank = $this->bank();

        $result = app(QuestionImporter::class)->import($bank, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\nA,P?,,x,y,,,a\n");

        $this->assertSame(1, $result['imported']);
    }

    public function test_json_import_and_csv_and_json_export_round_trip(): void
    {
        $bank = $this->bank();
        $json = json_encode(['questions' => [
            ['area' => 'Znakovi', 'question_text' => 'Pitanje, sa zarezom?', 'explanation' => 'Ob', 'options' => ['Da', 'Ne', 'Mozda'], 'correct' => 'c', 'image' => 'primjer.png', 'legal_review' => true],
        ]], JSON_UNESCAPED_UNICODE);

        $this->assertSame(1, app(QuestionImporter::class)->importJson($bank, (string) $json, 'JSON uvoz')['imported']);
        $this->assertSame(['imported' => 0, 'errors' => [['line' => 0, 'key' => 'empty']]], app(QuestionImporter::class)->importJson($bank, '{"questions": []}'));

        $exporter = app(QuestionExporter::class);
        $rows = $exporter->rows($bank);
        $this->assertSame('c', $rows[0]['correct']);
        $this->assertSame(['Da', 'Ne', 'Mozda'], $rows[0]['options']);

        $other = QuestionBank::create(['organization_id' => $this->org->id, 'name' => 'Druga', 'category' => 'B', 'source_type' => 'school_own', 'source_name' => 'Skola']);
        $this->assertSame(1, app(QuestionImporter::class)->import($other, $exporter->csv($bank))['imported']);
        $copy = Question::query()->where('question_bank_id', $other->id)->with('options')->sole();
        $this->assertSame('Pitanje, sa zarezom?', $copy->question_text);
        $this->assertSame('primjer.png', $copy->image);
        $this->assertTrue($copy->legal_review);
        $this->assertSame('Mozda', $copy->options->firstWhere('is_correct', true)->option_text);

        $decoded = json_decode($exporter->json($bank), true);
        $this->assertSame('vozacka-questions/1', $decoded['format']);
        $this->assertCount(1, $decoded['questions']);
    }

    public function test_export_neutralises_spreadsheet_formulas(): void
    {
        $bank = $this->bank();
        app(QuestionImporter::class)->import($bank, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\nA,=HYPERLINK(1),,x,y,,,a\n");

        $this->assertStringContainsString("'=HYPERLINK(1)", app(QuestionExporter::class)->csv($bank));
    }

    public function test_takedown_single_bulk_and_batch_are_reversible_audited_and_never_delete(): void
    {
        $bank = $this->bank();
        $importer = app(QuestionImporter::class);
        $importer->import($bank, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\nA,P1?,,x,y,,,a\nA,P2?,,x,y,,,a\n", 'Prva');
        $importer->import($bank, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\nA,P3?,,x,y,,,a\n", 'Druga');
        $publication = app(QuestionPublication::class);
        $first = QuestionImportBatch::query()->where('label', 'Prva')->sole();

        $this->assertSame(2, $publication->unpublishBatch($first));
        $this->assertSame(1, Question::query()->where('is_published', true)->count());
        $this->assertSame(3, Question::query()->count());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'question_batch.unpublished', 'resource_id' => $first->id]);
        $this->assertSame(2, DB::table('access_audit_logs')->where('action', 'question.unpublished')->count());

        $this->assertSame(2, $publication->republishBatch($first));
        $single = Question::query()->where('question_text', 'P3?')->sole();
        $this->assertSame(1, $publication->unpublish([$single]));
        $this->assertSame(0, $publication->unpublish([$single->refresh()]));
        $this->assertNotNull($single->refresh()->unpublished_at);
        $this->assertSame(1, $publication->republish([$single]));
        $this->assertNull($single->refresh()->unpublished_at);
        $this->assertSame(3, Question::query()->where('is_published', true)->count());
    }

    public function test_bank_export_route_is_staff_only_and_scoped_to_own_school(): void
    {
        $bank = $this->bank();
        app(QuestionImporter::class)->import($bank, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\nA,P1?,,x,y,,,a\n");
        $staff = $this->staff();
        $as = fn () => $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id]);

        $as()->get('/practice/pitanja/izvoz/'.$bank->id.'.csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->assertSee('P1?');
        $as()->get('/practice/pitanja/izvoz/'.$bank->id.'.json')->assertOk()->assertSee('vozacka-questions/1');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'question_bank.exported', 'resource_id' => $bank->id]);
        Auth::logout();
        $this->flushSession();
        $this->get('/practice/pitanja/izvoz/'.$bank->id.'.csv')->assertRedirect();

        $this->school();
        $intruder = $this->staff();
        $this->actingAs($intruder)->withSession(['active_organization_id' => $this->org->id])->get('/practice/pitanja/izvoz/'.$bank->id.'.csv')->assertNotFound();
    }
}
