<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Authorization\Permission;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class DemoSeeder extends Seeder
{
    public const string DEMO_ORGANIZATION = 'f1200000-0000-4000-8000-000000000001';

    public function run(): void
    {
        if (! app()->isLocal() && ! config('security.demo_seed_enabled')) {
            throw new \RuntimeException('Demo data is available only locally or when DEMO_SEED_ENABLED=true (staging/demo instance).');
        }

        if (! app()->isLocal() && DB::table('organizations')->where('id', '<>', self::DEMO_ORGANIZATION)->exists()) {
            throw new \RuntimeException('Refusing to seed demo data: the database contains organizations other than the demo school.');
        }

        DB::transaction(function (): void {
            $organization = self::DEMO_ORGANIZATION;
            $staff = 'f1200000-0000-4000-8000-000000000003';
            $learner = 'f1200000-0000-4000-8000-000000000004';
            $location = 'f1200000-0000-4000-8000-000000000007';
            $instructor = 'f1200000-0000-4000-8000-000000000008';
            $vehicle = 'f1200000-0000-4000-8000-000000000009';
            $student = 'f1200000-0000-4000-8000-000000000010';
            $enrollment = 'f1200000-0000-4000-8000-000000000011';
            $theoryClass = 'f1200000-0000-4000-8000-000000000015';
            $secondStudent = 'f1200000-0000-4000-8000-000000000016';
            $password = Hash::make('Vozacka-Demo-2026!');

            $created = DB::table('organizations')->insertOrIgnore([
                'id' => $organization, 'legal_name' => 'Vozačka Demo', 'public_name' => 'Vozačka Demo',
                'country_code' => 'BA', 'status' => 'active', 'subscription_plan' => 'business', 'subscription_status' => 'active',
            ]);

            DB::table('users')->insertOrIgnore([
                ['id' => 'f1200000-0000-4000-8000-000000000002', 'email' => 'admin@vozacka.test', 'password_hash' => $password, 'is_platform_admin' => true],
                ['id' => $staff, 'email' => 'osoblje@vozacka.test', 'password_hash' => $password, 'is_platform_admin' => false],
                ['id' => $learner, 'email' => 'polaznik@vozacka.test', 'password_hash' => $password, 'is_platform_admin' => false],
            ]);

            app(SetsPostgresTenantVariable::class)->set($organization);
            $tenant = ['organization_id' => $organization];
            DB::table('organization_memberships')->insertOrIgnore([
                $tenant + [
                    'id' => 'f1200000-0000-4000-8000-000000000005', 'user_id' => $staff, 'role' => 'admin',
                    'permissions' => json_encode(array_column(Permission::cases(), 'value'), JSON_THROW_ON_ERROR),
                ],
                $tenant + ['id' => 'f1200000-0000-4000-8000-000000000006', 'user_id' => $learner, 'role' => 'student', 'permissions' => '[]'],
            ]);

            $records = [
                'locations' => ['id' => $location, 'name' => 'Sarajevo'],
                'instructors' => [
                    'id' => $instructor, 'location_id' => $location, 'display_name' => 'Amar Demo',
                    'email' => 'amar@vozacka.test', 'license_number' => 'DEMO-LIC-001',
                    'license_expires_on' => now()->addYear()->toDateString(),
                ],
                'vehicles' => [
                    'id' => $vehicle, 'location_id' => $location, 'license_plate' => 'DEMO-001',
                    'make' => 'Škoda', 'model' => 'Fabia', 'category' => 'B', 'registration_expiry' => now()->addYear()->toDateString(),
                ],
                'students' => [
                    'id' => $student, 'user_id' => $learner, 'first_name' => 'Lejla', 'last_name' => 'Demo',
                    'email' => 'polaznik@vozacka.test',
                ],
                'enrollments' => ['id' => $enrollment, 'student_id' => $student, 'category' => 'B', 'training_minutes' => 180],
                'lessons' => [
                    'id' => 'f1200000-0000-4000-8000-000000000012', 'enrollment_id' => $enrollment,
                    'instructor_id' => $instructor, 'vehicle_id' => $vehicle,
                    'starts_at' => now()->addDay()->setTime(9, 0), 'ends_at' => now()->addDay()->setTime(9, 45),
                ],
                'exams' => [
                    'id' => 'f1200000-0000-4000-8000-000000000013', 'enrollment_id' => $enrollment,
                    'student_id' => $student, 'exam_type' => 'theory', 'scheduled_at' => now()->addWeek()->setTime(11, 30),
                ],
                'invoices' => [
                    'id' => 'f1200000-0000-4000-8000-000000000014', 'student_id' => $student,
                    'invoice_number' => 'DEMO-001', 'invoice_status' => 'issued', 'amount' => 150,
                    'currency' => 'BAM', 'description' => 'Prva rata za obuku B kategorije',
                    'due_on' => today()->addDays(14),
                ],
            ];

            foreach ($records as $table => $record) {
                if (! DB::table($table)->where($tenant)->where('id', $record['id'])->exists()) {
                    DB::table($table)->insertOrIgnore($tenant + $record);
                }
            }

            DB::table('students')->insertOrIgnore($tenant + [
                'id' => $secondStudent, 'first_name' => 'Nedim', 'last_name' => 'Demo',
            ]);
            DB::table('theory_classes')->insertOrIgnore($tenant + [
                'id' => $theoryClass, 'title' => 'Pravila prednosti prolaza',
                'instructor_id' => $instructor, 'location_id' => $location, 'category' => 'B',
                'starts_at' => now()->addDays(2)->setTime(17, 0), 'ends_at' => now()->addDays(2)->setTime(18, 0),
            ]);
            DB::table('theory_class_attendees')->insertOrIgnore([
                $tenant + [
                    'id' => 'f1200000-0000-4000-8000-000000000017', 'theory_class_id' => $theoryClass,
                    'student_id' => $student, 'attended' => true, 'attendance_status' => 'present',
                ],
                $tenant + [
                    'id' => 'f1200000-0000-4000-8000-000000000018', 'theory_class_id' => $theoryClass,
                    'student_id' => $secondStudent, 'attended' => false, 'attendance_status' => 'absent',
                ],
            ]);

            $bank = 'f1200000-0000-4000-8000-000000000019';
            DB::table('question_banks')->insertOrIgnore($tenant + [
                'id' => $bank, 'name' => 'Demo · Sigurna vožnja', 'category' => 'B',
                'description' => 'Originalna demonstracijska pitanja za isprobavanje portala.',
            ]);
            $quiz = [
                ['Pažnja', 'Šta učiniti ako osjetiš pospanost tokom vožnje?', 'Zaustaviti se na sigurnom mjestu i odmoriti.', 'Povećati brzinu da prije stigneš.', 'Odmor umanjuje rizik vožnje u stanju umora.'],
                ['Vidljivost', 'Kako prilagoditi vožnju kada je vidljivost znatno smanjena?', 'Usporiti i povećati razmak.', 'Voziti bliže vozilu ispred.', 'Veći razmak ostavlja više vremena za reakciju.'],
                ['Priprema', 'Kada treba podesiti sjedište i ogledala?', 'Prije početka vožnje.', 'Tek nakon ulaska u promet.', 'Podešavanje prije kretanja smanjuje odvlačenje pažnje.'],
            ];
            foreach ($quiz as $index => [$area, $text, $correct, $wrong, $explanation]) {
                $questionId = sprintf('f1200000-0000-4000-8000-%012d', 20 + $index * 3);
                DB::table('questions')->insertOrIgnore($tenant + [
                    'id' => $questionId, 'question_bank_id' => $bank, 'category' => 'B', 'area' => $area,
                    'question_text' => $text, 'correct_answer' => $correct, 'explanation' => $explanation,
                ]);
                foreach ([$correct, $wrong] as $optionIndex => $option) {
                    DB::table('question_options')->insertOrIgnore($tenant + [
                        'id' => sprintf('f1200000-0000-4000-8000-%012d', 21 + $index * 3 + $optionIndex),
                        'question_id' => $questionId, 'option_text' => $option, 'is_correct' => $optionIndex === 0, 'sort_order' => $optionIndex,
                    ]);
                }
            }

            DB::table('training_assignments')->insertOrIgnore($tenant + [
                'id' => 'f1200000-0000-4000-8000-000000000029',
                'theory_class_id' => $theoryClass, 'title' => 'Priprema za teorijsku nastavu',
                'instructions' => 'Ponovi pitanja iz demo testa o pažnji, vidljivosti i pripremi za vožnju pa potvrdi završetak.',
                'published' => true,
            ]);

            if ($created !== 0) {
                DB::table('access_audit_logs')->insert([
                    'acting_organization_id' => $organization, 'action' => 'demo.seeded',
                    'resource_type' => 'organization', 'resource_id' => $organization,
                ]);
            }
        });
    }
}
