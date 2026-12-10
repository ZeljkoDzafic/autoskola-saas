<?php

declare(strict_types=1);

namespace App\Domain\Billing\Plans;

use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\Vehicle;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Jedino mjesto koje odlucuje sta skola smije prema planu (T-26): koji je plan na snazi, koliko je potroseno i smije li se dodati
 * polaznik, instruktor, vozilo, termin ili poruka. FAIL-CLOSED: nepoznat plan, istekao trial, otkaz, prekoracena odgoda i skola
 * bez pretplate dobijaju `free`. Podaci se nikad ne brisu; samo se blokira dodavanje preko limita. Ovo je preporuka za ljudski pregled.
 */
final class EntitlementService
{
    public function __construct(
        private readonly PlanCatalog $catalog,
        private readonly TenantContext $tenant,
        private readonly SetsPostgresTenantVariable $variable,
        private readonly AuditLogger $audit,
    ) {}

    public function catalog(): PlanCatalog
    {
        return $this->catalog;
    }

    public function state(string $organizationId, ?CarbonImmutable $now = null): EntitlementState
    {
        $now ??= CarbonImmutable::now();
        $org = DB::table('organizations')->where('id', $organizationId)->first(['subscription_plan', 'subscription_status', 'subscription_period_ends_on']);
        if ($org === null || $org->subscription_status === 'unconfigured' || $org->subscription_plan === null) {
            return new EntitlementState($this->catalog->unsubscribed(), 'none', null, null);
        }

        $code = is_string($org->subscription_plan) ? $org->subscription_plan : '';
        $end = is_string($org->subscription_period_ends_on) ? CarbonImmutable::parse($org->subscription_period_ends_on, config()->string('plans.billing_timezone', 'Europe/Sarajevo'))->endOfDay() : null;
        $free = $this->catalog->free();
        $plan = $this->catalog->find($code);
        if ($plan === null) {
            return new EntitlementState($free, 'unknown_plan', $end, $code);
        }
        $grace = $this->catalog->graceDays();

        return match ($org->subscription_status) {
            // Trial bez zadatog kraja se ne tumaci povoljno.
            'trial' => $end !== null && $end->greaterThanOrEqualTo($now) ? new EntitlementState($plan, 'trial', $end, $code) : new EntitlementState($free, 'trial_expired', $end, $code),
            'active' => $end !== null && $end->addDays($grace)->lessThan($now) ? new EntitlementState($free, 'lapsed', $end, $code) : new EntitlementState($plan, 'active', $end, $code),
            'past_due' => $end !== null && $end->addDays($grace)->greaterThanOrEqualTo($now) ? new EntitlementState($plan, 'past_due', $end, $code) : new EntitlementState($free, 'lapsed', $end, $code),
            default => new EntitlementState($free, 'cancelled', $end, $code),
        };
    }

    public function plan(string $organizationId, ?CarbonImmutable $now = null): Plan
    {
        return $this->state($organizationId, $now)->plan;
    }

    public function hasFeature(string $organizationId, string $feature): bool
    {
        return $this->plan($organizationId)->hasFeature($feature);
    }

    /** @throws FeatureNotInPlan */
    public function assertFeature(string $organizationId, string $feature): void
    {
        $plan = $this->plan($organizationId);
        if (! $plan->hasFeature($feature)) {
            throw new FeatureNotInPlan($feature, $plan->code);
        }
    }

    public function allowsChannel(string $organizationId, string $channel, ?CarbonImmutable $now = null): bool
    {
        if ($channel === 'email') {
            return true;
        }
        $plan = $this->plan($organizationId, $now);
        if (! $plan->allowsChannel($channel)) {
            return false;
        }
        $max = $plan->limit('messages_per_month');

        return $max === null || $this->usage($organizationId, 'messages_per_month', $now) < $max;
    }

    public function canAdd(string $organizationId, string $limit, ?CarbonImmutable $at = null): bool
    {
        $max = $this->plan($organizationId)->limit($limit);

        return $max === null || $this->usage($organizationId, $limit, $at) < $max;
    }

    /** @throws PlanLimitExceeded */
    public function assertCanAdd(string $organizationId, string $limit, ?CarbonImmutable $at = null): void
    {
        $plan = $this->plan($organizationId);
        $max = $plan->limit($limit);
        if ($max !== null && $this->usage($organizationId, $limit, $at) >= $max) {
            $this->audit->record(new AuditEvent(action: 'plan.limit_blocked', resourceType: 'organization', resourceId: $organizationId, result: 'denied',
                context: ['limit' => $limit, 'max' => $max, 'plan' => $plan->code], actingOrganizationId: $organizationId));
            throw new PlanLimitExceeded($limit, $max, $plan->code);
        }
    }

    /** @return array<string, array{used: int, max: int|null}> potrosnja po limitima za stranicu Plan i potrosnja */
    public function overview(string $organizationId): array
    {
        $plan = $this->plan($organizationId);
        $rows = [];
        foreach (PlanCatalog::LIMITS as $limit) {
            $rows[$limit] = ['used' => $this->usage($organizationId, $limit), 'max' => $plan->limit($limit)];
        }

        return $rows;
    }

    public function usage(string $organizationId, string $limit, ?CarbonImmutable $at = null): int
    {
        $at ??= CarbonImmutable::now();

        // Tabele su pod RLS: brojanje ide u tenant kontekstu te skole, inace bi vratilo 0 i limit bi se tiho zaobisao.
        return $this->tenant->runFor($organizationId, fn (): int => DB::transaction(function () use ($organizationId, $limit, $at): int {
            $this->variable->set($organizationId);

            return match ($limit) {
                'students' => (int) Enrollment::query()->where('organization_id', $organizationId)->where('status', 'active')->distinct()->count('student_id'),
                'instructors' => Instructor::query()->where('organization_id', $organizationId)->where('status', 'active')->count(),
                'vehicles' => Vehicle::query()->where('organization_id', $organizationId)->where('status', 'active')->count(),
                'lessons_per_month' => $this->lessonsInMonth($organizationId, $at),
                'messages_per_month' => $this->messagesInMonth($organizationId, $at),
                default => 0,
            };
        }));
    }

    /** Nova prijava aktivnog upisa ne povecava broj polaznika ako polaznik vec ima aktivan upis. */
    public function studentAlreadyCounted(string $organizationId, string $studentId): bool
    {
        return $this->tenant->runFor($organizationId, fn (): bool => DB::transaction(function () use ($organizationId, $studentId): bool {
            $this->variable->set($organizationId);

            return Enrollment::query()->where('organization_id', $organizationId)->where('student_id', $studentId)->where('status', 'active')->exists();
        }));
    }

    /** Pocinje probni period (npr. pri otvaranju skole). */
    public function startTrial(string $organizationId, ?string $planCode = null): void
    {
        $code = $planCode ?? config()->string('plans.signup_plan', 'start');
        DB::table('organizations')->where('id', $organizationId)->update([
            'subscription_plan' => $code, 'subscription_status' => 'trial',
            'subscription_period_ends_on' => CarbonImmutable::now()->addDays($this->catalog->trialDays())->toDateString(),
        ]);
        $this->audit->record(new AuditEvent(action: 'subscription.trial_started', resourceType: 'organization', resourceId: $organizationId, context: ['plan' => $code], actingOrganizationId: $organizationId));
    }

    /** Skolama kojima je istekao trial status postaje `cancelled` (efektivni plan je ionako free). Idempotentno. */
    public function expireDueTrials(?CarbonImmutable $now = null): int
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone(config()->string('plans.billing_timezone', 'Europe/Sarajevo'))->toDateString();
        $due = DB::table('organizations')->where('subscription_status', 'trial')->where(fn (Builder $q) => $q->whereNull('subscription_period_ends_on')->orWhere('subscription_period_ends_on', '<', $today))->pluck('id');
        foreach ($due as $id) {
            $id = is_string($id) ? $id : '';
            DB::table('organizations')->where('id', $id)->update(['subscription_status' => 'cancelled']);
            $this->audit->record(new AuditEvent(action: 'subscription.trial_expired', resourceType: 'organization', resourceId: $id, actingOrganizationId: $id));
        }

        return $due->count();
    }

    public function organization(string $organizationId): ?Organization
    {
        return Organization::query()->find($organizationId);
    }

    private function lessonsInMonth(string $organizationId, CarbonImmutable $at): int
    {
        [$from, $to] = $this->monthBounds($at);

        return Lesson::query()->where('organization_id', $organizationId)->where('lesson_status', '!=', 'cancelled')
            ->where('starts_at', '>=', $from->utc())->where('starts_at', '<', $to->utc())->count();
    }

    private function messagesInMonth(string $organizationId, CarbonImmutable $at): int
    {
        [$from, $to] = $this->monthBounds($at);

        return DB::table('message_log')->where('organization_id', $organizationId)->where('channel', '!=', 'email')->where('status', 'sent')
            ->where('created_at', '>=', $from->utc())->where('created_at', '<', $to->utc())->count();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function monthBounds(CarbonImmutable $at): array
    {
        $start = $at->setTimezone(config()->string('plans.billing_timezone', 'Europe/Sarajevo'))->startOfMonth();

        return [$start, $start->addMonthNoOverflow()];
    }
}
