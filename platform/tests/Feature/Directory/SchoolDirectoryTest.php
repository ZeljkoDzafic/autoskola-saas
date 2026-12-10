<?php

declare(strict_types=1);

namespace Tests\Feature\Directory;

use App\Domain\Directory\SchoolDirectory;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Organization;
use App\Models\SchoolReview;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class SchoolDirectoryTest extends DatabaseTestCase
{
    use BuildsSchool;

    /** @param list<int> $ratings */
    private function reviews(Organization $org, array $ratings, string $status = 'published'): void
    {
        foreach ($ratings as $i => $rating) {
            $user = User::factory()->create();
            $student = Student::factory()->create(['organization_id' => $org->id, 'user_id' => $user->id]);
            DB::table('school_reviews')->insert([
                'organization_id' => $org->id, 'student_id' => $student->id, 'user_id' => $user->id,
                'rating' => $rating, 'body' => $i === 0 ? 'Komentar '.$org->public_name : null, 'status' => $status,
            ]);
        }
    }

    private function practicalExams(Organization $org, int $passed, int $failed): void
    {
        $student = Student::factory()->create(['organization_id' => $org->id]);
        $enrollment = Enrollment::factory()->create(['organization_id' => $org->id, 'student_id' => $student->id, 'category' => 'C']);
        foreach ([['passed', $passed], ['failed', $failed]] as [$status, $count]) {
            foreach (range(1, max(1, $count)) as $_) {
                if ($count === 0) {
                    break;
                }
                Exam::factory()->create([
                    'organization_id' => $org->id, 'student_id' => $student->id, 'enrollment_id' => $enrollment->id,
                    'exam_type' => 'practical', 'exam_status' => $status, 'scheduled_at' => now()->subDays(10),
                ]);
            }
        }
    }

    public function test_ranking_weights_rating_by_review_count_and_puts_unrated_schools_last(): void
    {
        $many = Organization::factory()->create(['public_name' => 'Mnogo ocjena', 'city' => 'Sarajevo']);
        $few = Organization::factory()->create(['public_name' => 'Dvije petice', 'city' => 'Banja Luka']);
        $none = Organization::factory()->create(['public_name' => 'Bez ocjena', 'city' => 'Mostar']);
        Organization::factory()->create(['public_name' => 'Neaktivna', 'status' => 'pending']);
        $this->reviews($many, [5, 5, 4, 5, 4, 5, 5, 4, 5, 5]);
        $this->reviews($few, [5, 5]);
        $this->reviews($few, [1, 1, 1], 'hidden');

        $names = app(SchoolDirectory::class)->search()->pluck('public_name')->all();

        $this->assertSame(['Mnogo ocjena', 'Dvije petice', 'Bez ocjena'], $names);
        $few = app(SchoolDirectory::class)->search()->firstWhere('public_name', 'Dvije petice');
        $this->assertSame(2, $few->rating_count);
        $this->assertSame(5.0, $few->rating_avg);
    }

    public function test_filters_by_city_and_category_and_sorts_by_pass_rate_with_minimum_sample(): void
    {
        $a = Organization::factory()->create(['public_name' => 'A škola', 'city' => 'Tuzla']);
        $b = Organization::factory()->create(['public_name' => 'B škola', 'city' => 'tuzla']);
        $c = Organization::factory()->create(['public_name' => 'C škola', 'city' => 'Zenica']);
        $this->practicalExams($a, 6, 4);
        $this->practicalExams($b, 2, 0);
        $this->practicalExams($c, 9, 1);

        $directory = app(SchoolDirectory::class);
        $this->assertSame(['C škola', 'A škola', 'B škola'], $directory->search(sort: 'pass_rate')->pluck('public_name')->all());
        $this->assertSame(90.0, $directory->search(sort: 'pass_rate')->first()->pass_rate);
        $this->assertNull($directory->search()->firstWhere('public_name', 'B škola')->pass_rate, 'manje od 5 ispita = bez prolaznosti');
        $this->assertSame(['A škola', 'B škola'], $directory->search(city: 'TUZLA', sort: 'name')->pluck('public_name')->all());
        $this->assertSame(['C'], $directory->search(city: 'Zenica')->first()->categories);
        $this->assertSame([], $directory->search(category: 'A')->all());
        $this->assertSame(['Tuzla', 'Zenica', 'tuzla'], $directory->cities());
    }

    public function test_directory_page_profile_and_json_show_ratings(): void
    {
        $org = Organization::factory()->create(['public_name' => 'Auto-škola Test', 'city' => 'Bihać']);
        $this->reviews($org, [4, 5]);
        $this->reviews($org, [1], 'hidden');

        $this->get('/skole', ['Accept-Language' => ''])->assertOk()
            ->assertSee('<html lang="sr">', false)->assertSee('Auto-škola Test')->assertSee('4,5')->assertSee('2 ocene')->assertSee('Bihać');
        $this->get('/skole?city=Mostar')->assertOk()->assertDontSee('Auto-škola Test');
        $this->get('/skole?sort=nepostojeci')->assertSessionHasErrors('sort');

        $this->get('/skole/'.$org->id)->assertOk()->assertSee('Komentar Auto-škola Test')->assertDontSee('★ 1');
        $this->get('/skole/00000000-0000-4000-8000-000000000000')->assertNotFound();

        $this->getJson('/public/schools?sort=rating')->assertOk()
            ->assertJsonPath('data.0.public_name', 'Auto-škola Test')->assertJsonPath('data.0.rating_count', 2)
            ->assertJsonPath('data.0.rating_avg', 4.5)->assertJsonPath('meta.sort', 'rating');
    }

    public function test_only_learners_with_completed_training_can_rate_and_a_new_rating_replaces_the_old(): void
    {
        $this->school();
        [$student, $enrollment, $user] = $this->student();
        $as = fn () => $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id]);

        $as()->get('/student')->assertOk()->assertSee(__('directory.review.not_eligible'));
        $as()->post('/student/ocjena', ['rating' => 5])->assertForbidden();

        Exam::factory()->create([
            'organization_id' => $this->org->id, 'student_id' => $student->id, 'enrollment_id' => $enrollment->id,
            'exam_type' => 'theory', 'exam_status' => 'passed', 'scheduled_at' => now()->subDay(),
        ]);
        $as()->post('/student/ocjena', ['rating' => 6])->assertSessionHasErrors('rating');
        $as()->post('/student/ocjena', ['rating' => 4, 'body' => '  Dobro  '])->assertRedirect('/student');
        $as()->post('/student/ocjena', ['rating' => 5, 'body' => ''])->assertRedirect('/student');

        $review = SchoolReview::query()->where('organization_id', $this->org->id)->sole();
        $this->assertSame(5, $review->rating);
        $this->assertNull($review->body);
        $this->assertSame(2, DB::table('access_audit_logs')->where('action', 'school_review.submitted')->count());
        $as()->get('/student')->assertOk()->assertSee(__('directory.review.yours', ['rating' => 5]));
    }

    public function test_only_platform_admins_moderate_reviews(): void
    {
        $this->school();
        $review = new SchoolReview;
        $admin = User::factory()->create(['is_platform_admin' => true]);

        $this->assertTrue(Gate::forUser($admin)->allows('update', $review));
        $this->assertFalse(Gate::forUser($this->staff())->allows('update', $review));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $review));
    }
}
