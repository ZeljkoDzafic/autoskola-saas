<?php

declare(strict_types=1);

namespace Tests\Feature\Registers;

use App\Domain\Registers\RegisterRenderer;
use App\Domain\Registers\RegisterTemplates;
use App\Models\EnrollmentRegisterEntry;
use App\Models\Lesson;
use App\Models\RegisterSetting;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class RegistersTest extends DatabaseTestCase
{
    use BuildsSchool;

    private function start(): CarbonImmutable
    {
        return CarbonImmutable::parse('2027-01-01');
    }

    private function end(): CarbonImmutable
    {
        return CarbonImmutable::parse('2027-12-31');
    }

    public function test_matricna_knjiga_has_fields_a_to_h_and_the_unconfirmed_stamp(): void
    {
        $this->school();
        [$student, $enrollment] = $this->student();
        $student->update(['last_name' => 'Hadžić', 'first_name' => 'Amir', 'date_of_birth' => '2005-04-03']);
        $enrollment->update(['enrolled_on' => '2027-02-01']);
        $entry = EnrollmentRegisterEntry::create([
            'organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'father_name' => 'Kemal',
            'medical_certificate_number' => '77/27', 'medical_certificate_issuer' => 'Dom zdravlja Tuzla',
            'theory_certificate_date' => '2027-03-01', 'theory_certificate_number' => 'T-5', 'remark' => '=cmd()',
        ]);
        $this->assertSame(1, $entry->register_number);

        $doc = RegisterTemplates::forCountry('BA')->matricnaKnjiga($this->org->id, $this->start(), $this->end());

        $this->assertSame('BA-46/12', $doc->templateCode);
        $this->assertStringContainsString('NEPOTVRĐENO', $doc->stamp);
        $this->assertCount(8, $doc->sections[0]['columns']);
        $row = $doc->sections[0]['rows'][0];
        $this->assertSame('1', $row[0]);
        $this->assertSame('Hadžić, Kemal, Amir', $row[1]);
        $this->assertSame('03.04.2005.', $row[2]);
        $this->assertSame('77/27 Dom zdravlja Tuzla', $row[3]);
        $this->assertSame('01.03.2027. #T-5', $row[4]);
        $this->assertStringContainsString("'=cmd()", app(RegisterRenderer::class)->csv($doc), 'formula-like cells are escaped');
    }

    public function test_register_numbers_are_sequential_per_school(): void
    {
        $this->school();
        [, $e1] = $this->student();
        [, $e2] = $this->student();
        $a = EnrollmentRegisterEntry::create(['organization_id' => $this->org->id, 'enrollment_id' => $e1->id]);
        $b = EnrollmentRegisterEntry::create(['organization_id' => $this->org->id, 'enrollment_id' => $e2->id]);

        $this->assertSame([1, 2], [$a->register_number, $b->register_number]);
    }

    public function test_theory_diary_lists_candidates_sessions_and_absences(): void
    {
        $this->school();
        $instructor = $this->instructor('Predavač Jedan');
        [$present] = $this->student();
        [$absent] = $this->student();
        $class = TheoryClass::create([
            'organization_id' => $this->org->id, 'instructor_id' => $instructor->id, 'location_id' => $this->location->id, 'title' => 'Znakovi i pravo prvenstva',
            'category' => 'B', 'starts_at' => '2027-02-01 16:00:00+00', 'ends_at' => '2027-02-01 17:30:00+00', 'capacity' => 20, 'group_label' => 'G-1',
        ]);
        TheoryClass::create([
            'organization_id' => $this->org->id, 'instructor_id' => $instructor->id, 'location_id' => $this->location->id, 'title' => 'Druga grupa',
            'category' => 'B', 'starts_at' => '2027-02-02 16:00:00+00', 'ends_at' => '2027-02-02 17:00:00+00', 'capacity' => 20, 'group_label' => 'G-2',
        ]);
        TheoryClassAttendee::create(['organization_id' => $this->org->id, 'theory_class_id' => $class->id, 'student_id' => $present->id, 'attendance_status' => 'present']);
        TheoryClassAttendee::create(['organization_id' => $this->org->id, 'theory_class_id' => $class->id, 'student_id' => $absent->id, 'attendance_status' => 'absent']);

        $doc = RegisterTemplates::forCountry('BA')->theoryDiary($this->org->id, 'G-1', $this->start(), $this->end());

        $this->assertCount(2, $doc->sections);
        $this->assertCount(2, $doc->sections[0]['rows'], 'two candidates');
        $this->assertCount(1, $doc->sections[1]['rows'], 'only group G-1 sessions');
        $this->assertSame('Znakovi i pravo prvenstva', $doc->sections[1]['rows'][0][2]);
        $this->assertStringContainsString($absent->last_name, $doc->sections[1]['rows'][0][3]);
        $this->assertStringNotContainsString($present->last_name, $doc->sections[1]['rows'][0][3]);
        $this->assertContains('Predavač Jedan', array_column($doc->header, 1));
    }

    public function test_instructor_diary_per_candidate_with_vehicle_km_and_class_hours(): void
    {
        $this->school();
        $instructor = $this->instructor('Instruktor A');
        $vehicle = $this->vehicle('B', 'K11-A-222');
        [$s1, $e1] = $this->student();
        [, $e2] = $this->student();
        $base = ['organization_id' => $this->org->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id, 'lesson_status' => 'completed', 'attendance_status' => 'present'];
        Lesson::create($base + ['enrollment_id' => $e1->id, 'starts_at' => '2027-02-03 09:00:00+00', 'ends_at' => '2027-02-03 10:30:00+00', 'training_unit' => 'Kretanje u saobraćaju', 'km_start' => 1000, 'km_end' => 1030]);
        Lesson::create($base + ['enrollment_id' => $e2->id, 'starts_at' => '2027-02-03 11:00:00+00', 'ends_at' => '2027-02-03 12:00:00+00']);
        Lesson::create(array_merge($base, ['enrollment_id' => $e2->id, 'starts_at' => '2027-02-04 11:00:00+00', 'ends_at' => '2027-02-04 12:00:00+00', 'lesson_status' => 'scheduled']));

        $template = RegisterTemplates::forCountry('BA');
        $all = $template->instructorDiary($this->org->id, $instructor->id, $this->start(), $this->end());
        $this->assertCount(2, $all->sections[0]['rows'], 'only completed lessons');
        $this->assertCount(9, $all->sections[0]['columns']);

        $one = $template->instructorDiary($this->org->id, $instructor->id, $this->start(), $this->end(), $e1->id);
        $this->assertCount(1, $one->sections[0]['rows']);
        $this->assertSame(['03.02.2027.', $s1->last_name.' '.$s1->first_name, 'Kretanje u saobraćaju', 'K11-A-222', '1000', '1030', '09:00 - 10:30', '2', ''], $one->sections[0]['rows'][0]);
    }

    public function test_other_countries_get_an_empty_frame_without_legal_content(): void
    {
        $this->school();
        $doc = RegisterTemplates::forCountry('RS')->matricnaKnjiga($this->org->id, $this->start(), $this->end());

        $this->assertTrue($doc->emptyFrame);
        $this->assertSame([], $doc->sections);
        $this->assertSame('EMPTY-RS', $doc->templateCode);
        $this->assertStringContainsString('NEPOTVRĐENO', $doc->stamp);
    }

    public function test_stamp_changes_only_with_a_recorded_decision_and_still_says_not_official(): void
    {
        $this->school();
        RegisterSetting::create(['organization_id' => $this->org->id, 'electronic_decision_status' => 'approved', 'decision_reference' => 'Rješenje 12/27']);

        $doc = RegisterTemplates::forCountry('BA')->matricnaKnjiga($this->org->id, $this->start(), $this->end());

        $this->assertStringContainsString('Rješenje 12/27', $doc->stamp);
        $this->assertStringContainsString('nije službeni obrazac', $doc->stamp);
    }

    public function test_pdf_and_csv_downloads_for_staff_are_audited_and_marked_internal(): void
    {
        $this->school();
        $staff = $this->staff();
        $instructor = $this->instructor();
        $query = ['from' => '2027-01-01', 'to' => '2027-12-31'];
        $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->withHeaders(['Accept-Language' => 'sr']);

        $pdf = $this->get('/practice/evidencije/matricna.pdf?'.http_build_query($query))->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
        $this->assertSame('unconfirmed-internal', $pdf->headers->get('X-Register-Status'));

        $csv = $this->get('/practice/evidencije/instruktor.csv?'.http_build_query($query + ['instructor_id' => $instructor->id]))->assertOk();
        $this->assertStringContainsString('NEPOTVRĐENO / INTERNO', (string) $csv->getContent());
        $this->assertSame(2, DB::table('access_audit_logs')->where('action', 'registers.exported')->count());

        $this->get('/practice/evidencije/matricna.pdf?from=2027-12-31&to=2027-01-01')->assertSessionHasErrors('to');
        $this->get('/practice/evidencije/nepoznato.pdf?'.http_build_query($query))->assertNotFound();
    }

    public function test_registers_pdf_renders_diacritics_without_error_for_theory_and_instructor(): void
    {
        $this->school();
        $instructor = $this->instructor('Šćepan Đurđević');
        $renderer = app(RegisterRenderer::class);
        $template = RegisterTemplates::forCountry('BA');

        $this->assertStringStartsWith('%PDF', $renderer->pdf($template->theoryDiary($this->org->id, null, $this->start(), $this->end())));
        $this->assertStringStartsWith('%PDF', $renderer->pdf($template->instructorDiary($this->org->id, $instructor->id, $this->start(), $this->end())));
    }
}
