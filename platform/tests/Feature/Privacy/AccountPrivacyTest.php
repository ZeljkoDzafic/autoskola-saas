<?php

declare(strict_types=1);

namespace Tests\Feature\Privacy;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ConsentService;
use App\Domain\Messaging\ReminderService;
use App\Domain\Privacy\AccountRequests;
use App\Domain\Privacy\MarketingConsentService;
use App\Mail\AccountRequestLink;
use App\Models\Exam;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class AccountPrivacyTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private User $user;

    private Student $learner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school();
        [$this->learner, , $this->user] = $this->student();
        $this->learner->forceFill(['first_name' => 'Ana', 'last_name' => 'Petrovic', 'email' => $this->user->email, 'jmbg' => '0101990170001', 'date_of_birth' => '1990-01-01'])->save();
    }

    private function link(string $kind): string
    {
        $url = null;
        Mail::fake();
        app(AccountRequests::class)->request((string) $this->user->email, $kind);
        Mail::assertSent(AccountRequestLink::class, function (AccountRequestLink $m) use (&$url): bool {
            $url = $m->link;

            return true;
        });

        return (string) $url;
    }

    public function test_public_request_gives_the_same_response_for_every_address_and_never_acts_on_get(): void
    {
        Mail::fake();
        $known = $this->post('/zahtjev-za-podatke/brisanje', ['email' => $this->user->email]);
        $unknown = $this->post('/zahtjev-za-podatke/brisanje', ['email' => 'nobody@example.test']);
        $staff = $this->staff();
        $staffMail = $this->post('/zahtjev-za-podatke/brisanje', ['email' => $staff->email]);

        foreach ([$known, $unknown, $staffMail] as $response) {
            $response->assertViewIs('privacy.requested');
        }
        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        Mail::assertSent(AccountRequestLink::class, 1);

        $url = $this->link('erasure');
        $this->get($url)->assertOk()->assertSee('<form', false);
        $this->assertNull(DB::table('account_requests')->whereNotNull('confirmed_at')->first());
        $this->assertSame('Ana', Student::query()->find($this->learner->id)->first_name);
    }

    public function test_signed_link_is_single_use_tamper_proof_and_post_schedules_erasure_with_grace(): void
    {
        $url = $this->link('erasure');

        $this->post(str_replace('signature=', 'signature=x', $url))->assertForbidden();
        $this->post($url)->assertOk();
        $row = DB::table('account_requests')->where('kind', 'erasure')->whereNotNull('confirmed_at')->first();
        $this->assertSame(now()->addDays(14)->toDateString(), $row->scheduled_for);
        $this->post($url)->assertStatus(410);
        $this->get($url)->assertStatus(410);
        $this->assertSame('Ana', Student::query()->find($this->learner->id)->first_name, 'nothing is anonymised before the grace period ends');
    }

    public function test_due_erasure_anonymises_account_and_keeps_school_records_without_identity(): void
    {
        $channel = app(ConsentService::class);
        $channel->optIn($this->learner, 'telegram', '555');
        app(MarketingConsentService::class)->grant($this->learner, 'in_school');
        $user = $this->user;
        $email = $user->email;
        app(AccountRequests::class)->scheduleForUser($user);

        $this->assertSame(0, app(AccountRequests::class)->processDue(now()->addDays(13)->startOfDay()));
        $this->assertSame(1, app(AccountRequests::class)->processDue(now()->addDays(14)->startOfDay()));
        $this->assertSame(0, app(AccountRequests::class)->processDue(now()->addDays(30)));

        $this->selectOrganization($this->org->id);
        $student = Student::query()->findOrFail($this->learner->id);
        $this->assertSame([null, null, null, null], [$student->email, $student->phone, $student->jmbg, $student->date_of_birth]);
        $this->assertNotSame('Ana', $student->first_name);
        $this->assertSame(1, DB::table('enrollments')->where('student_id', $student->id)->count());
        $this->assertSame(0, DB::table('messaging_consents')->where('student_id', $student->id)->count());
        $this->assertNotNull(DB::table('marketing_consents')->where('student_id', $student->id)->value('revoked_at'));
        $this->assertNull(User::query()->find($user->id)->email);
        $this->assertNull(User::query()->where('email', $email)->first());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'account.erasure_executed', 'resource_id' => $user->id]);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'student.anonymized']);
    }

    public function test_cancelled_erasure_is_not_executed_and_staff_accounts_are_not_erasable(): void
    {
        $requests = app(AccountRequests::class);
        $requests->scheduleForUser($this->user);
        $this->assertTrue($requests->cancel($this->user));
        $this->assertSame(0, $requests->processDue(now()->addDays(60)));
        $this->assertSame('Ana', Student::query()->find($this->learner->id)->first_name);

        $this->expectException(\DomainException::class);
        $requests->scheduleForUser($this->staff());
    }

    public function test_export_link_downloads_json_once_with_own_data_and_no_secrets(): void
    {
        $other = Organization::factory()->create();
        $url = $this->link('export');

        $response = $this->post($url)->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $data = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($this->user->email, $data['account']['email']);
        $this->assertCount(1, $data['schools']);
        $this->assertSame('Ana', $data['schools'][0]['profile']['first_name']);
        $this->assertCount(1, $data['schools'][0]['enrollments']);
        $this->assertStringNotContainsString('token_hash', $response->getContent());
        $this->assertStringNotContainsString('password', $response->getContent());
        $this->assertNotNull($other->id);
        $this->post($url)->assertStatus(410);
    }

    public function test_request_rate_limit_is_silent_and_portal_export_and_erase_require_auth_and_password(): void
    {
        Mail::fake();
        RateLimiter::clear('account-request:'.hash('sha256', 'export|'.$this->user->email));
        for ($i = 0; $i < 5; $i++) {
            app(AccountRequests::class)->request((string) $this->user->email, 'export');
        }
        Mail::assertSent(AccountRequestLink::class, 3);

        $this->post('/student/privatnost/izvoz')->assertRedirect();
        $session = ['active_organization_id' => $this->org->id];
        $this->actingAs($this->user)->withSession($session)->post('/student/privatnost/izvoz')->assertOk()->assertHeader('Content-Type', 'application/json; charset=utf-8');
        $this->actingAs($this->user)->withSession($session)->post('/student/privatnost/brisanje', ['password' => 'wrong', 'phrase' => 'OBRISI'])->assertSessionHasErrors('password');
        $this->assertNull(app(AccountRequests::class)->pendingErasure($this->user));
    }

    public function test_marketing_consent_is_audited_revocable_versioned_and_gates_exam_messages(): void
    {
        $consents = app(MarketingConsentService::class);
        $first = $consents->grant($this->learner, 'student_portal', actorId: $this->user->id);
        $this->assertSame($first->id, $consents->grant($this->learner, 'student_portal')->id);
        $this->assertSame('exam-v1', $first->notice_version);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'marketing_consent.granted', 'resource_id' => $first->id]);

        $this->assertTrue($consents->revoke($this->learner, actorId: $this->user->id));
        $this->assertFalse($consents->revoke($this->learner));
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'marketing_consent.revoked']);
        $this->assertNotNull(DB::table('marketing_consents')->value('revoked_at'), 'history is kept');

        // Poruke o ispitu: bez pristanka nista, sa pristankom jedna poruka.
        $now = CarbonImmutable::parse('2027-03-01 08:00:00', 'UTC');
        $viber = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($viber);
        app(ConsentService::class)->optIn($this->learner, 'viber', 'v-1');
        [, $enrollment] = [null, DB::table('enrollments')->where('student_id', $this->learner->id)->first()];
        Exam::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'student_id' => $this->learner->id, 'exam_type' => 'theory', 'exam_status' => 'scheduled', 'scheduled_at' => $now->addHours(10)]);

        $this->assertSame(0, app(ReminderService::class)->sendDue($this->org->id, $now));
        $consents->grant($this->learner, 'in_school');
        $this->assertSame(1, app(ReminderService::class)->sendDue($this->org->id, $now));
        $this->assertCount(1, $viber->sent);
    }

    public function test_marketing_consents_are_tenant_isolated_under_restricted_role(): void
    {
        app(MarketingConsentService::class)->grant($this->learner, 'in_school');
        $mine = $this->org->id;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('marketing_consents')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine]);

            return [$foreign, DB::table('marketing_consents')->count()];
        });

        $this->assertSame([0, 1], $counts);
    }
}
