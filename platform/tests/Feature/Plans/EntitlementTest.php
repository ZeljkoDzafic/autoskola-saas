<?php

declare(strict_types=1);

namespace Tests\Feature\Plans;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Billing\Plans\FeatureNotInPlan;
use App\Domain\Billing\Plans\PlanLimitExceeded;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\Student;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class EntitlementTest extends DatabaseTestCase
{
    use BuildsSchool;

    protected function setUp(): void
    {
        parent::setUp();
        config(['plans.unsubscribed_plan' => 'free']);
    }

    private function plan(?string $plan, string $status, ?string $end = null): void
    {
        DB::table('organizations')->where('id', $this->org->id)->update(['subscription_plan' => $plan, 'subscription_status' => $status, 'subscription_period_ends_on' => $end]);
    }

    private function service(): EntitlementService
    {
        return app(EntitlementService::class);
    }

    public function test_school_without_subscription_gets_free_plan_fail_closed(): void
    {
        $this->school();
        $state = $this->service()->state($this->org->id);

        $this->assertSame('free', $state->plan->code);
        $this->assertSame('none', $state->status);
        $this->assertFalse($this->service()->hasFeature($this->org->id, 'online_payments'));
        $this->assertFalse($this->service()->allowsChannel($this->org->id, 'sms'));
        $this->assertTrue($this->service()->allowsChannel($this->org->id, 'email'));
    }

    public function test_state_matrix_degrades_to_free_unless_trial_active_or_in_grace(): void
    {
        $this->school();
        $today = CarbonImmutable::now()->toDateString();
        $cases = [
            ['pro', 'trial', now()->addDay()->toDateString(), 'pro', 'trial'],
            ['pro', 'trial', now()->subDay()->toDateString(), 'free', 'trial_expired'],
            ['pro', 'trial', null, 'free', 'trial_expired'],
            ['pro', 'active', null, 'pro', 'active'],
            ['pro', 'active', now()->subDays(3)->toDateString(), 'pro', 'active'],
            ['pro', 'active', now()->subDays(30)->toDateString(), 'free', 'lapsed'],
            ['pro', 'past_due', now()->subDays(3)->toDateString(), 'pro', 'past_due'],
            ['pro', 'past_due', now()->subDays(30)->toDateString(), 'free', 'lapsed'],
            ['pro', 'past_due', null, 'free', 'lapsed'],
            ['pro', 'cancelled', $today, 'free', 'cancelled'],
            ['made-up', 'active', null, 'free', 'unknown_plan'],
        ];
        foreach ($cases as [$plan, $status, $end, $expectedPlan, $expectedStatus]) {
            $this->plan($plan, $status, $end);
            $state = $this->service()->state($this->org->id);
            $this->assertSame([$expectedPlan, $expectedStatus], [$state->plan->code, $state->status], "$plan/$status/$end");
        }
    }

    public function test_instructor_and_vehicle_limits_block_the_second_active_record_on_free(): void
    {
        $this->school();
        $this->instructor('Prvi');
        $this->vehicle();

        try {
            $this->instructor('Drugi');
            $this->fail('instructor limit not enforced');
        } catch (PlanLimitExceeded $e) {
            $this->assertSame('instructors', $e->limit);
        }
        $this->expectException(PlanLimitExceeded::class);
        $this->vehicle('B', 'B22-B-222');
    }

    public function test_paid_plan_raises_limits_and_counts_only_own_school(): void
    {
        $this->school();
        $this->plan('start', 'active');
        foreach (['A', 'B', 'C'] as $name) {
            $this->instructor($name);
        }
        $this->assertSame(3, $this->service()->usage($this->org->id, 'instructors'));
        $this->assertFalse($this->service()->canAdd($this->org->id, 'instructors'));

        $other = Organization::factory()->create();
        $this->assertSame(0, $this->service()->usage($other->id, 'instructors'));
        $this->selectOrganization($this->org->id);
    }

    public function test_student_limit_counts_distinct_active_enrollments(): void
    {
        $this->school();
        config(['plans.plans.free.limits.students' => 2]);
        [$s1] = $this->student();
        [$s2] = $this->student();
        // Drugi upis istog polaznika ne povecava broj.
        Enrollment::factory()->create(['organization_id' => $this->org->id, 'student_id' => $s1->id, 'category' => 'A', 'status' => 'active']);
        $this->assertSame(2, $this->service()->usage($this->org->id, 'students'));

        $this->expectException(PlanLimitExceeded::class);
        $user = Student::factory()->create(['organization_id' => $this->org->id]);
        Enrollment::factory()->create(['organization_id' => $this->org->id, 'student_id' => $user->id, 'category' => 'B', 'status' => 'active']);
    }

    public function test_features_channels_and_message_quota(): void
    {
        $this->school();
        $this->plan('start', 'active');
        $this->assertTrue($this->service()->hasFeature($this->org->id, 'self_booking'));
        $this->assertFalse($this->service()->hasFeature($this->org->id, 'online_payments'));
        $this->assertTrue($this->service()->allowsChannel($this->org->id, 'telegram'));
        $this->assertFalse($this->service()->allowsChannel($this->org->id, 'sms'));

        config(['plans.plans.start.limits.messages_per_month' => 1]);
        DB::table('message_log')->insert(['organization_id' => $this->org->id, 'channel' => 'telegram', 'template' => 't', 'status' => 'sent']);
        $this->assertFalse($this->service()->allowsChannel($this->org->id, 'telegram'));

        $this->expectException(FeatureNotInPlan::class);
        $this->service()->assertFeature($this->org->id, 'online_payments');
    }

    public function test_monthly_lesson_limit_counts_non_cancelled_lessons_of_that_month(): void
    {
        $this->school();
        config(['plans.plans.free.limits.lessons_per_month' => 1]);
        [, $enrollment] = $this->student();
        $instructor = $this->instructor();
        $vehicle = $this->vehicle();
        $start = CarbonImmutable::now()->startOfMonth()->addDays(10)->setTime(10, 0);
        $make = fn (CarbonImmutable $at, string $status = 'scheduled') => Lesson::create([
            'organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id,
            'starts_at' => $at, 'ends_at' => $at->addHour(), 'lesson_status' => $status,
        ]);
        $make($start, 'cancelled');
        $make($start);
        $this->assertSame(1, $this->service()->usage($this->org->id, 'lessons_per_month', $start));

        $this->expectException(PlanLimitExceeded::class);
        $make($start->addDay());
    }

    public function test_trial_start_and_expire_command_are_idempotent_and_audited(): void
    {
        $this->school();
        $this->service()->startTrial($this->org->id);
        $row = DB::table('organizations')->where('id', $this->org->id)->first();
        $this->assertSame(['start', 'trial'], [$row->subscription_plan, $row->subscription_status]);
        $this->assertSame(now()->addDays(30)->toDateString(), $row->subscription_period_ends_on);

        $this->assertSame('start', $this->service()->state($this->org->id)->plan->code);
        $this->plan('start', 'trial', now()->subDay()->toDateString());

        $this->artisan('plans:expire-trials')->assertSuccessful();
        $this->assertSame('cancelled', DB::table('organizations')->where('id', $this->org->id)->value('subscription_status'));
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'subscription.trial_expired', 'resource_id' => $this->org->id]);

        $this->artisan('plans:expire-trials')->expectsOutputToContain('0')->assertSuccessful();
    }
}
