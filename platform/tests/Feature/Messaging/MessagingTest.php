<?php

declare(strict_types=1);

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Channels\InfobipSmsChannel;
use App\Domain\Messaging\Channels\TelegramChannel;
use App\Domain\Messaging\Channels\ViberChannel;
use App\Domain\Messaging\ConsentService;
use App\Domain\Messaging\Exceptions\ChannelDeliveryFailed;
use App\Domain\Messaging\Exceptions\ChannelNotConfigured;
use App\Domain\Messaging\ReminderService;
use App\Domain\Messaging\StudentMessenger;
use App\Domain\Privacy\MarketingConsentService;
use App\Models\BookingSetting;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class MessagingTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    public function test_every_adapter_is_fail_closed_without_flag_or_keys(): void
    {
        Http::fake();
        $registry = app(ChannelRegistry::class);

        foreach (['sms', 'viber', 'telegram', 'email'] as $key) {
            $this->assertFalse($registry->get($key)->isUsable(), $key);
        }
        $this->assertSame([], $registry->usable());

        // Ukljucena zastavica bez kljuceva i dalje ne radi.
        config(['messaging.channels.sms.enabled' => true]);
        $this->assertFalse($registry->get('sms')->isUsable());
        $this->expectException(ChannelNotConfigured::class);
        try {
            $registry->get('sms')->send('38761000000', 'x');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_infobip_sms_posts_with_app_authorization(): void
    {
        Http::fake(['*' => Http::response(['messages' => [['messageId' => 'm-1', 'status' => ['groupId' => 1]]]])]);
        $channel = new InfobipSmsChannel(['enabled' => true, 'api_key' => 'KEY', 'base_url' => 'https://x.api.infobip.com', 'sender' => 'Skola']);

        $this->assertSame('m-1', $channel->send('38761000000', 'Zdravo'));
        Http::assertSent(fn ($r) => $r->url() === 'https://x.api.infobip.com/sms/2/text/advanced'
            && $r->hasHeader('Authorization', 'App KEY') && $r['messages'][0]['destinations'][0]['to'] === '38761000000');
    }

    public function test_provider_rejections_are_failures_without_leaking_recipient(): void
    {
        Http::fake(['*' => Http::response(['status' => 5])]);
        $viber = new ViberChannel(['enabled' => true, 'auth_token' => 'T', 'sender' => 'Skola', 'base_url' => 'https://chatapi.viber.com']);
        try {
            $viber->send('secret-subscriber', 'x');
            $this->fail('expected failure');
        } catch (ChannelDeliveryFailed $e) {
            $this->assertStringNotContainsString('secret-subscriber', $e->getMessage());
        }

        Http::fake(['*' => Http::response(['ok' => false])]);
        $this->expectException(ChannelDeliveryFailed::class);
        (new TelegramChannel(['enabled' => true, 'bot_token' => 'B', 'base_url' => 'https://api.telegram.org']))->send('1', 'x');
    }

    public function test_opt_in_is_required_for_sms_viber_and_telegram_and_opt_out_is_immediate(): void
    {
        $this->school();
        [$student] = $this->student();
        $channel = new FakeChannel('sms');
        app(ChannelRegistry::class)->fake($channel);
        $messenger = app(StudentMessenger::class);

        $this->assertFalse($messenger->send($student, 'lesson', ['time' => 'x']), 'no consent -> nothing sent');
        $this->assertSame([], $channel->sent);

        app(ConsentService::class)->optIn($student, 'sms', '38761111222');
        $this->assertTrue($messenger->send($student, 'lesson', ['time' => '01.01.2027. 10:00']));
        $this->assertSame('38761111222', $channel->sent[0][0]);

        app(ConsentService::class)->optOut($student, 'sms');
        $this->assertFalse($messenger->send($student, 'lesson', ['time' => 'x']));
        $this->assertCount(1, $channel->sent);
        $this->assertSame(2, DB::table('access_audit_logs')->whereIn('action', ['messaging.opt_in', 'messaging.opt_out'])->count());
    }

    public function test_failed_channel_falls_back_to_the_next_and_is_logged(): void
    {
        $this->school();
        [$student] = $this->student();
        $telegram = new FakeChannel('telegram', fail: true);
        $sms = new FakeChannel('sms');
        app(ChannelRegistry::class)->fake($telegram);
        app(ChannelRegistry::class)->fake($sms);
        app(ConsentService::class)->optIn($student, 'telegram', '1');
        app(ConsentService::class)->optIn($student, 'sms', '2');

        $this->assertTrue(app(StudentMessenger::class)->send($student, 'lesson', ['time' => 'x']));
        $this->assertCount(1, $sms->sent);
        $this->assertSame(['failed', 'sent'], DB::table('message_log')->orderBy('created_at')->orderBy('status')->pluck('status')->sort()->values()->all());
    }

    public function test_reminders_cover_lesson_exam_and_theory_and_are_idempotent(): void
    {
        $this->school();
        $now = CarbonImmutable::parse('2027-03-01 08:00:00', 'UTC');
        CarbonImmutable::setTestNow($now);
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        [$student, $enrollment] = $this->student();
        $channel = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($channel);
        app(ConsentService::class)->optIn($student, 'viber', 'v-1');
        // B2: poruke o ispitu traze marketinski pristanak.
        app(MarketingConsentService::class)->grant($student, 'in_school');

        Lesson::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'lesson_status' => 'scheduled', 'starts_at' => $now->addHours(5), 'ends_at' => $now->addHours(6)]);
        Lesson::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'lesson_status' => 'scheduled', 'starts_at' => $now->addHours(40), 'ends_at' => $now->addHours(41)]);
        Exam::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'student_id' => $student->id, 'exam_type' => 'theory',
            'exam_status' => 'scheduled', 'scheduled_at' => $now->addHours(10)]);
        $class = TheoryClass::create(['organization_id' => $this->org->id, 'instructor_id' => $instructor->id, 'location_id' => $this->location->id,
            'title' => 'Znakovi', 'category' => 'B', 'starts_at' => $now->addHours(20), 'ends_at' => $now->addHours(21), 'capacity' => 10]);
        TheoryClassAttendee::create(['organization_id' => $this->org->id, 'theory_class_id' => $class->id, 'student_id' => $student->id]);

        $reminders = app(ReminderService::class);
        $this->assertSame(3, $reminders->sendDue($this->org->id, $now), 'lesson(5h) + exam(10h) + theory(20h); lesson at 40h is outside the window');
        $this->assertSame(0, $reminders->sendDue($this->org->id, $now), 'second run sends nothing');
        $this->assertCount(3, $channel->sent);
        CarbonImmutable::setTestNow();
    }

    public function test_reminder_command_is_a_noop_without_enabled_channels(): void
    {
        $this->artisan('reminders:send')->expectsOutputToContain('No messaging channel')->assertSuccessful();
    }

    public function test_message_and_booking_tables_are_tenant_isolated_by_rls(): void
    {
        $this->school();
        [$student] = $this->student();
        app(ConsentService::class)->optIn($student, 'telegram', '1');
        BookingSetting::create(['organization_id' => $this->org->id, 'self_booking_enabled' => true]);
        $first = $this->org;

        $second = Organization::factory()->create();
        $count = fn (string $table): int => $this->asRestrictedRole(function () use ($second, $table): int {
            $this->selectOrganization($second->id);

            return DB::table($table)->count();
        });
        $this->assertSame(0, $count('messaging_consents'));
        $this->assertSame(0, $count('booking_settings'));

        $own = $this->asRestrictedRole(function () use ($first): int {
            $this->selectOrganization($first->id);

            return DB::table('messaging_consents')->count();
        });
        $this->assertSame(1, $own);
    }
}
