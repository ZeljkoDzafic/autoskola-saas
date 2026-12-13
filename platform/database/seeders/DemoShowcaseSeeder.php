<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Learning\ContentStatus;
use App\Domain\Learning\CourseCloner;
use App\Domain\Learning\StarterPack;
use App\Domain\Simulator\ScenarioCatalog;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\LearningProgress;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorSession;
use App\Models\SimulatorViolation;
use App\Models\User;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo podaci za nove stranice (ucenje, simulator, rokovi) uz DemoSeeder: pocetni paket ucenja kopiran u demo skolu i OBJAVLJEN direktno
 * (samo za demo/screenshotove; u stvarnoj skoli objavu radi strucni pregled), nekoliko sesija simulatora sa prekrsajima i rokovi polaznika.
 * Isti uslov kao DemoSeeder: lokalno ili DEMO_SEED_ENABLED=true. Ponovno pokretanje ne duplira podatke.
 */
final class DemoShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal() && ! config('security.demo_seed_enabled') && ! app()->environment('testing')) {
            throw new \RuntimeException('Demo showcase data is available only locally or when DEMO_SEED_ENABLED=true.');
        }
        $organization = DemoSeeder::DEMO_ORGANIZATION;
        $student = 'f1200000-0000-4000-8000-000000000010';
        $enrollment = 'f1200000-0000-4000-8000-000000000011';
        $staff = User::query()->where('email', 'osoblje@vozacka.test')->firstOrFail();

        app(StarterPack::class)->install();
        $pack = DB::transaction(function (): ?LearningCourse {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");

            return LearningCourse::withoutGlobalScopes()->whereNull('organization_id')->where('category', 'B')->orderBy('sort_order')->first();
        });
        DB::selectOne("select set_config('autoskola.platform_operations', '', false)");

        DB::transaction(function () use ($organization, $student, $enrollment, $staff, $pack): void {
            app(SetsPostgresTenantVariable::class)->set($organization);
            app(TenantContext::class)->set($organization);
            $tenant = ['organization_id' => $organization];

            if ($pack !== null && ! LearningCourse::query()->where('organization_id', $organization)->exists()) {
                // Pocetni paket je nacrt sa [PROVJERA]; kopija za demo se objavljuje direktno, bez toka odobravanja.
                $this->installAsPublishedPack($pack, $staff);
            }
            $first = LearningLesson::query()->where('organization_id', $organization)->where('status', ContentStatus::Published->value)->orderBy('sort_order')->first();
            if ($first !== null && ! LearningProgress::query()->where('student_id', $student)->exists()) {
                LearningProgress::create($tenant + ['student_id' => $student, 'lesson_id' => $first->id, 'lesson_version' => 1, 'started_at' => now()->subDays(2), 'last_opened_at' => now()->subDay(), 'read_at' => now()->subDay()]);
            }

            $catalog = app(ScenarioCatalog::class);
            $scenario = $catalog->find('001-stop-semafor');
            if ($scenario !== null && ! SimulatorSession::query()->where('student_id', $student)->exists()) {
                foreach ([[5, ['red_light', 'stop_not_made']], [4, ['red_light']], [3, ['stop_not_made', 'speeding']], [1, []]] as $i => [$daysAgo, $types]) {
                    $points = $types === [] ? 0 : 5;
                    $session = SimulatorSession::create($tenant + [
                        'student_id' => $student, 'scenario_id' => $scenario->id, 'client_session_id' => 'demo-showcase-'.$i, 'source' => 'web',
                        'scenario_key' => $scenario->key, 'scenario_version' => $scenario->version, 'ruleset_key' => $scenario->ruleset_key, 'ruleset_version' => $scenario->ruleset_version,
                        'started_at' => now()->subDays($daysAgo), 'duration_s' => 420 + $i * 60, 'points' => $points, 'passed' => $points < $scenario->fail_at_points, 'content_hash' => hash('sha256', 'demo-showcase-'.$i),
                    ]);
                    foreach ($types as $n => $type) {
                        SimulatorViolation::create($tenant + ['session_id' => $session->id, 'type' => $type, 't_s' => 20 + $n * 15, 'points' => $type === 'speeding' ? 3 : 5]);
                    }
                }
                SimulatorAssignment::create($tenant + ['student_id' => $student, 'scenario_id' => $scenario->id, 'assigned_by' => $staff->id, 'due_on' => today()->addDays(7), 'required_passes' => 2, 'status' => 'active']);
            }

            // Instruktor sa vlastitim nalogom (stranica "Moj dan"): vezan za demo instruktora, jedan termin danas.
            $instructorId = 'f1200000-0000-4000-8000-000000000008';
            $instructorUser = DB::table('users')->where('email', 'instruktor@vozacka.test')->value('id');
            if ($instructorUser === null) {
                $instructorUser = 'f1200000-0000-4000-8000-000000000031';
                DB::table('users')->insert(['id' => $instructorUser, 'email' => 'instruktor@vozacka.test', 'password_hash' => DB::table('users')->where('email', 'osoblje@vozacka.test')->value('password_hash'), 'is_platform_admin' => false]);
                DB::table('organization_memberships')->insert($tenant + ['user_id' => $instructorUser, 'role' => 'instructor', 'permissions' => json_encode(['student.read', 'lesson.manage', 'exam.manage'], JSON_THROW_ON_ERROR)]);
                DB::table('instructors')->where('organization_id', $organization)->where('id', $instructorId)->update(['user_id' => $instructorUser]);
                DB::table('lessons')->insert($tenant + [
                    'enrollment_id' => $enrollment, 'instructor_id' => $instructorId, 'vehicle_id' => 'f1200000-0000-4000-8000-000000000009',
                    'starts_at' => now()->setTime(15, 0), 'ends_at' => now()->setTime(15, 45),
                ]);
            }

            if (! DB::table('student_deadlines')->where('student_id', $student)->exists()) {
                DB::table('student_deadlines')->insert([
                    $tenant + ['student_id' => $student, 'enrollment_id' => $enrollment, 'kind' => 'medical_certificate', 'label' => 'Ljekarsko uvjerenje', 'due_on' => today()->addDays(12)],
                    $tenant + ['student_id' => $student, 'enrollment_id' => $enrollment, 'kind' => 'theory_exam', 'label' => 'Teorijski ispit', 'due_on' => today()->addDays(40)],
                ]);
            }
        });
    }

    private function installAsPublishedPack(LearningCourse $pack, User $staff): void
    {
        $now = now();
        $published = ['status' => ContentStatus::Published->value, 'reviewed_by' => $staff->id, 'reviewed_at' => $now, 'published_at' => $now];
        $awaiting = ['status' => ContentStatus::AwaitingReview->value, 'reviewed_by' => null, 'reviewed_at' => null, 'published_at' => null];
        // Kloniranje uzima samo objavljene teme: paket se privremeno oznaci objavljenim (mase izmjene bez modela), pa vrati na "ceka pregled".
        DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");
        LearningLesson::withoutGlobalScopes()->where('course_id', $pack->id)->update($published);
        $copy = app(CourseCloner::class)->clone($pack, DemoSeeder::DEMO_ORGANIZATION, $staff);
        LearningLesson::withoutGlobalScopes()->where('course_id', $pack->id)->update($awaiting);
        DB::selectOne("select set_config('autoskola.platform_operations', '', true)");
        LearningLesson::query()->where('course_id', $copy->id)->update($published);
        LearningCourse::query()->whereKey($copy->id)->update($published);
    }
}
