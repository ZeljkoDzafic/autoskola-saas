<?php

declare(strict_types=1);

namespace Tests\Feature\Training;

use App\Domain\Training\QuestionPublication;
use App\Filament\Practice\Resources\Questions\QuestionResource;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionImportBatch;
use App\Support\SafeSvg;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/** Originalni seed 'original-v1' prolazi validaciju importera, ulazi kao nacrt u jednoj seriji, odobrava se i skida jednim potezom. */
final class QuestionSeedImportTest extends DatabaseTestCase
{
    use BuildsSchool;

    private const string SEED = 'seeders/data/questions-original-v1.csv';

    private function bank(): QuestionBank
    {
        $this->school();

        return QuestionBank::create([
            'organization_id' => $this->org->id, 'name' => 'Seed', 'category' => 'B', 'source_type' => 'school_own', 'source_name' => 'Skola',
        ]);
    }

    public function test_seed_imports_as_one_draft_batch_then_approves_and_takes_down_in_one_step(): void
    {
        $bank = $this->bank();
        $expected = count(file(database_path(self::SEED), FILE_SKIP_EMPTY_LINES)) - 1;

        $this->artisan('questions:import-seed', ['path' => database_path(self::SEED), '--bank' => $bank->id, '--label' => 'original-v1', '--draft' => true])->assertSuccessful();

        $batch = QuestionImportBatch::query()->sole();
        $this->assertSame('original-v1', $batch->label);
        $count = Question::query()->where('import_batch_id', $batch->id)->count();
        $this->assertGreaterThanOrEqual(150, $count);
        $this->assertSame($batch->rows_imported, $count);
        $this->assertSame(0, Question::query()->where('is_published', true)->count());
        $this->assertSame($count, Question::query()->where('legal_review', true)->count());
        $this->assertTrue(Question::query()->get()->every(fn (Question $q): bool => QuestionResource::pendingReview($q)));
        $this->assertTrue(Question::query()->with('options')->get()->every(fn (Question $q): bool => $q->options->where('is_correct', true)->count() === 1 && $q->options->count() >= 2));
        $this->assertGreaterThan(0, $expected);

        $publication = app(QuestionPublication::class);
        $this->assertSame($count, $publication->republishBatch($batch));
        $this->assertSame($count, Question::query()->where('is_published', true)->count());

        $this->assertSame($count, $publication->unpublishBatch($batch));
        $this->assertSame(0, Question::query()->where('is_published', true)->count());
        $this->assertSame($count, Question::query()->count());
        $this->assertSame(0, Question::query()->get()->filter(fn (Question $q): bool => QuestionResource::pendingReview($q))->count());
    }

    public function test_organization_option_sets_context_before_finding_bank(): void
    {
        $bank = $this->bank();

        $this->artisan('questions:import-seed', ['path' => database_path(self::SEED), '--bank' => $bank->id, '--organization' => $bank->organization_id, '--label' => 'org-opt', '--draft' => true])->assertSuccessful();
        $this->assertTrue(QuestionImportBatch::query()->withoutGlobalScopes()->where('question_bank_id', $bank->id)->where('label', 'org-opt')->exists());
    }

    public function test_invalid_seed_file_imports_nothing(): void
    {
        $bank = $this->bank();
        $path = sys_get_temp_dir().'/bad-seed-'.uniqid().'.csv';
        file_put_contents($path, "area,question_text,explanation,option_a,option_b,option_c,option_d,correct\nA,P,,x,y,,,z\n");

        $this->artisan('questions:import-seed', ['path' => $path, '--bank' => $bank->id])->assertFailed();
        unlink($path);

        $this->assertSame(0, Question::query()->count());
    }

    /** @return list<string> */
    private function seedImages(): array
    {
        $handle = fopen(database_path(self::SEED), 'rb');
        $header = fgetcsv($handle, escape: '\\');
        $column = array_search('image', $header, true);
        $images = [];
        while (($row = fgetcsv($handle, escape: '\\')) !== false) {
            if (isset($row[$column]) && $row[$column] !== '') {
                $images[$row[$column]] = true;
            }
        }
        fclose($handle);

        return array_keys($images);
    }

    public function test_every_image_named_in_the_seed_exists_and_is_a_valid_safe_svg(): void
    {
        $images = $this->seedImages();
        $this->assertCount(14, $images);
        foreach ($images as $name) {
            $this->assertMatchesRegularExpression('/^[a-z0-9][a-z0-9_-]*\.svg$/', $name);
            $path = config('training.question_images_path').'/'.$name;
            $this->assertFileExists($path, $name);
            $this->assertSame([], SafeSvg::problems((string) file_get_contents($path)), $name);
        }
    }

    public function test_import_copies_safe_images_next_to_the_seed_and_skips_unsafe_ones(): void
    {
        $bank = $this->bank();
        $dir = sys_get_temp_dir().'/seed-'.uniqid();
        mkdir($dir.'/images', 0775, true);
        $target = $dir.'/served';
        config(['training.question_images_path' => $target]);
        file_put_contents($dir.'/seed.csv', "area,question_text,explanation,option_a,option_b,option_c,option_d,correct,image\nZnaci,P1,,x,y,,,a,dobar.svg\nZnaci,P2,,x,y,,,b,los.svg\nZnaci,P3,,x,y,,,a,nema.svg\n");
        file_put_contents($dir.'/images/dobar.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4" fill="#c8102e"/></svg>');
        file_put_contents($dir.'/images/los.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script></svg>');

        $this->artisan('questions:import-seed', ['path' => $dir.'/seed.csv', '--bank' => $bank->id])
            ->expectsOutputToContain('Slika preskocena (nije sigurna): los.svg')
            ->expectsOutputToContain('Slika nedostaje: nema.svg')
            ->expectsOutputToContain('Kopirano slika: 1')
            ->assertSuccessful();

        $this->assertFileExists($target.'/dobar.svg');
        $this->assertFileDoesNotExist($target.'/los.svg');
        $this->assertSame(3, Question::query()->count());
    }
}
