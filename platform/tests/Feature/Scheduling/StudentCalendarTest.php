<?php

declare(strict_types=1);

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\StudentCalendar;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Organization;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;

final class StudentCalendarTest extends DatabaseTestCase
{
    private function student(): Student
    {
        $organization = Organization::factory()->create();
        $this->selectOrganization($organization->id);

        return Student::factory()->create(['organization_id' => $organization->id]);
    }

    public function test_feed_contains_the_students_exam_and_nothing_else(): void
    {
        $student = $this->student();
        $enrollment = Enrollment::factory()->create(['organization_id' => $student->organization_id, 'student_id' => $student->id]);
        $exam = Exam::factory()->create([
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'enrollment_id' => $enrollment->id,
        ]);

        $token = StudentCalendar::issueToken($student);
        $response = $this->get('/kalendar/'.$token.'.ics');

        $response->assertOk();
        $this->assertStringStartsWith('text/calendar', (string) $response->headers->get('Content-Type'));
        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', (string) $body);
        $this->assertStringContainsString('UID:exam-'.$exam->id.'@vozacka.net', (string) $body);
        $this->assertStringContainsString("\r\n", (string) $body);
    }

    public function test_only_the_hash_is_stored_and_reissuing_revokes_the_old_link(): void
    {
        $student = $this->student();

        $old = StudentCalendar::issueToken($student);
        $stored = DB::table('students')->where('id', $student->id)->value('calendar_token_hash');
        $this->assertSame(64, strlen((string) $stored));
        $this->assertStringNotContainsString((string) $stored, $old);

        $new = StudentCalendar::issueToken($student->fresh());

        $this->get('/kalendar/'.$old.'.ics')->assertNotFound();
        $this->get('/kalendar/'.$new.'.ics')->assertOk();
    }

    public function test_malformed_and_foreign_tokens_return_404(): void
    {
        $student = $this->student();
        $token = StudentCalendar::issueToken($student);
        [, $secret] = explode('.', $token);
        $other = Organization::factory()->create();

        $this->get('/kalendar/nije-token.ics')->assertNotFound();
        $this->get('/kalendar/'.$other->id.'.'.$secret.'.ics')->assertNotFound();
    }
}
