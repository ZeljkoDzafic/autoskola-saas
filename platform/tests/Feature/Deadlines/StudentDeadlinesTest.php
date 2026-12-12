<?php

declare(strict_types=1);

namespace Tests\Feature\Deadlines;

use App\Domain\Deadlines\DeadlineService;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ConsentService;
use App\Domain\Messaging\ReminderService;
use App\Domain\Privacy\AccountErasure;
use App\Domain\Privacy\StudentDataExport;
use App\Models\Organization;
use App\Models\StudentDeadline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class StudentDeadlinesTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private function deadline(string $studentId, string $due, string $kind = 'medical', array $extra = []): StudentDeadline
    {
        return StudentDeadline::create(['organization_id' => $this->org->id, 'student_id' => $studentId, 'kind' => $kind, 'due_on' => $due] + $extra);
    }

    public function test_status_is_derived_from_date_and_warning_window(): void
    {
        $this->school();
        [$student] = $this->student();
        $today = CarbonImmutable::parse('2027-03-01');

        $this->assertSame('expired', DeadlineService::status($this->deadline($student->id, '2027-02-28'), $today));
        $this->assertSame('soon', DeadlineService::status($this->deadline($student->id, '2027-03-31'), $today), '30 days = soon');
        $this->assertSame('ok', DeadlineService::status($this->deadline($student->id, '2027-04-01'), $today), '31 days = ok');
        $this->assertSame('done', DeadlineService::status($this->deadline($student->id, '2027-02-01', extra: ['done_at' => now()]), $today));

        config(['reminders.deadlines.warning_days' => 10]);
        $this->assertSame('ok', DeadlineService::status($this->deadline($student->id, '2027-03-20'), $today), 'warning window is configurable');
    }

    public function test_attention_list_orders_open_deadlines_by_date(): void
    {
        $this->school();
        [$a] = $this->student();
        [$b] = $this->student();
        $this->deadline($a->id, '2027-03-20');
        $this->deadline($b->id, '2027-02-10');
        $this->deadline($b->id, '2027-03-05', extra: ['done_at' => now()]);
        $this->deadline($a->id, '2027-09-01');

        $list = app(DeadlineService::class)->attention($this->org->id, CarbonImmutable::parse('2027-03-01'));

        $this->assertSame(['2027-02-10', '2027-03-20'], $list->map(fn ($d) => $d->due_on->toDateString())->all());
    }

    public function test_student_reminders_are_neutral_deduped_per_window_and_respect_consent_and_hours(): void
    {
        $this->school();
        [$student] = $this->student();
        $channel = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($channel);
        $deadline = $this->deadline($student->id, '2027-03-08');
        $service = app(ReminderService::class);

        // Bez pristanka za Viber nista ne ide (e-mail kanal nije ukljucen).
        $at = fn (string $time) => CarbonImmutable::parse($time, 'UTC');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-01 09:00')));

        app(ConsentService::class)->optIn($student, 'viber', 'v-1');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-01 03:00')), 'night is outside the sending window');
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-01 09:00')), '7 days left = first window');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-01 09:30')), 'deduped');
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-07 09:00')), '1 day left = second window');
        $this->assertSame(0, $service->sendDue($this->org->id, $at('2027-03-08 09:00')), 'no third reminder');

        $this->assertCount(2, $channel->sent);
        $text = $channel->sent[0][1];
        $this->assertStringContainsString('08.03.2027.', $text);
        $this->assertStringNotContainsStringIgnoringCase('ljekar', $text, 'sensitive deadline type is never named');
        $this->assertStringNotContainsString('medical', $text);

        // Pomjeren rok dobija nove podsjetnike.
        $deadline->update(['due_on' => '2027-03-20']);
        $this->assertSame(1, $service->sendDue($this->org->id, $at('2027-03-14 09:00')));
        $this->assertCount(3, $channel->sent);
    }

    public function test_done_deadlines_are_not_reminded_and_moved_date_resets_school_notice(): void
    {
        $this->school();
        [$student] = $this->student();
        $channel = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($channel);
        app(ConsentService::class)->optIn($student, 'viber', 'v-1');
        $d = $this->deadline($student->id, '2027-03-03', extra: ['done_at' => now()]);

        $this->assertSame(0, app(ReminderService::class)->sendDue($this->org->id, CarbonImmutable::parse('2027-03-01 09:00', 'UTC')));

        $d->update(['done_at' => null, 'school_notified_level' => 'soon']);
        $this->assertNull($d->fresh()->school_notified_level, 'reopening resets the school notice');
    }

    public function test_school_command_is_a_noop_without_flag_and_real_mailer(): void
    {
        $this->school();
        [$student] = $this->student();
        $this->deadline($student->id, today()->addDays(5)->toDateString());
        $this->artisan('deadlines:notify')->expectsOutputToContain('disabled')->assertSuccessful();
    }

    public function test_school_notices_escalate_from_soon_to_expired_and_mark_state(): void
    {
        $this->school();
        [$student] = $this->student();
        $d = $this->deadline($student->id, '2027-03-10');
        $service = app(DeadlineService::class);

        $notices = $service->pendingSchoolNotices($this->org->id, CarbonImmutable::parse('2027-03-05'));
        $this->assertSame(['soon'], array_column($notices, 'level'));
        $service->markSchoolNotified($notices);
        $this->assertSame([], $service->pendingSchoolNotices($this->org->id, CarbonImmutable::parse('2027-03-06')));

        $expired = $service->pendingSchoolNotices($this->org->id, CarbonImmutable::parse('2027-03-11'));
        $this->assertSame(['expired'], array_column($expired, 'level'));
        $this->assertSame($d->id, $expired[0]['deadline']->id);
    }

    public function test_table_is_tenant_isolated_under_rls_and_fail_closed(): void
    {
        $this->school();
        [$student] = $this->student();
        $this->deadline($student->id, '2027-03-10');
        $mine = $this->org;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $none = DB::table('student_deadlines')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('student_deadlines')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine->id]);

            return [$none, $foreign, DB::table('student_deadlines')->count()];
        });
        $this->assertSame([0, 0, 1], $counts);
    }

    public function test_export_includes_and_erasure_removes_deadlines(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        $this->deadline($student->id, '2027-03-10');

        $export = app(StudentDataExport::class)->build($user);
        $this->assertCount(1, $export['schools'][0]['deadlines']);
        $this->assertArrayNotHasKey('note', (array) $export['schools'][0]['deadlines'][0]);

        app(AccountErasure::class)->execute($user);
        $this->selectOrganization($this->org->id);
        $this->assertSame(0, DB::table('student_deadlines')->where('student_id', $student->id)->count());
    }

    public function test_staff_can_list_deadlines_and_the_student_portal_shows_them(): void
    {
        $this->school();
        [$student, , $studentUser] = $this->student();
        $this->deadline($student->id, today()->addDays(3)->toDateString(), 'document', ['note' => 'interno']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id])->get('/practice/rokovi-polaznika')->assertOk();

        $this->actingAs($studentUser)->withSession(['active_organization_id' => $this->org->id])->get('/student')
            ->assertOk()->assertSee(__('smart.deadline.portal_title'))->assertDontSee('interno');
    }

    public function test_student_api_returns_own_deadlines_without_staff_note(): void
    {
        $this->school();
        [$student, , $user] = $this->student();
        [$other] = $this->student();
        $this->deadline($student->id, '2027-03-10', 'document', ['note' => 'tajna']);
        $this->deadline($other->id, '2027-03-11');

        $token = $user->createToken('t', ['student'])->plainTextToken;
        $response = $this->withToken($token)->withHeader('X-Organization-ID', $this->org->id)->getJson('/public/student/deadlines')->assertOk();
        $response->assertJsonCount(1, 'data')->assertJsonPath('data.0.kind', 'document');
        $this->assertStringNotContainsString('tajna', (string) $response->getContent());
    }
}
