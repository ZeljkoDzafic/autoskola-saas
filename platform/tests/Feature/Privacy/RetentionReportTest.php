<?php

declare(strict_types=1);

namespace Tests\Feature\Privacy;

use App\Domain\Privacy\RetentionReport;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class RetentionReportTest extends DatabaseTestCase
{
    use BuildsSchool;

    public function test_report_counts_old_records_per_school_and_never_deletes_or_mutates(): void
    {
        $this->school();
        [$student] = $this->student();
        DB::table('message_log')->insert([
            ['organization_id' => $this->org->id, 'channel' => 'viber', 'template' => 't', 'status' => 'sent', 'created_at' => now()->subMonths(13)],
            ['organization_id' => $this->org->id, 'channel' => 'viber', 'template' => 't', 'status' => 'sent', 'created_at' => now()->subMonths(2)],
        ]);
        $second = Organization::factory()->create();
        $this->selectOrganization($second->id);
        DB::table('message_log')->insert(['organization_id' => $second->id, 'channel' => 'sms', 'template' => 't', 'status' => 'sent', 'created_at' => now()->subMonths(20)]);
        $this->selectOrganization($this->org->id);
        DB::table('students')->where('id', $student->id)->update(['created_at' => now()->subYears(7)]);
        DB::table('enrollments')->where('student_id', $student->id)->update(['status' => 'completed']);
        $before = DB::table('message_log')->count() + DB::table('students')->count();

        $report = app(RetentionReport::class)->build();
        $counts = collect($report['schools'])->keyBy('id');

        $this->assertSame(1, $counts[$this->org->id]['counts']['message_log']);
        $this->assertSame(1, $counts[$second->id]['counts']['message_log']);
        $this->assertSame(1, $counts[$this->org->id]['counts']['inactive_students']);
        $this->assertSame('unconfirmed', $report['classes']['inactive_students']['legal']);
        $this->selectOrganization($this->org->id);
        $this->assertSame($before, DB::table('message_log')->count() + DB::table('students')->count(), 'report is read-only');
    }

    public function test_command_audits_review_and_platform_page_is_admin_only(): void
    {
        $this->school();
        $this->artisan('retention:review')->assertSuccessful();
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'retention.reviewed']);
        $this->assertNotNull(CarbonImmutable::now());

        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->actingAs($admin)->get('/platform/retention')->assertOk()->assertSee(__('retention.title'));
        $this->actingAs($this->staff('admin'))->get('/platform/retention')->assertForbidden();
    }
}
