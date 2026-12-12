<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Reports\InstructorRiskNotifier;
use App\Models\Organization;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Sedmicna e-posta instruktorima o njihovim polaznicima u riziku (iza INSTRUCTOR_RISK_ALERTS_ENABLED, stvarna dostava traži mail provajdera). */
final class NotifyInstructorRisk extends Command
{
    protected $signature = 'instructors:notify-risk';

    protected $description = 'E-mail instructors about their students who stopped practising or are declining';

    public function handle(TenantContext $tenant, SetsPostgresTenantVariable $postgres, InstructorRiskNotifier $notifier): int
    {
        if (! config('training.dashboard.instructor_emails') || in_array(config('mail.default'), ['log', 'array'], true)) {
            $this->line('Instructor risk e-mails are disabled or no real mailer is configured.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = false;
        foreach (Organization::query()->where('status', 'active')->select(['id'])->lazyById() as $organization) {
            try {
                $sent += $tenant->runFor($organization->id, fn (): int => DB::transaction(function () use ($organization, $postgres, $notifier): int {
                    $postgres->set($organization->id);

                    return $notifier->run($organization->id);
                }));
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }
        $this->info("Instructor risk notices sent: {$sent}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
