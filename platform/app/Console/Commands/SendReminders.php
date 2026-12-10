<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ReminderService;
use App\Models\Organization;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Send opted-in reminders (driving lesson, exam, theory class) through enabled channels';

    public function handle(TenantContext $tenant, SetsPostgresTenantVariable $postgres, ReminderService $reminders, ChannelRegistry $channels): int
    {
        if ($channels->usable() === []) {
            $this->line('No messaging channel is enabled and configured; nothing sent.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = false;
        foreach (Organization::query()->where('status', 'active')->select(['id'])->lazyById() as $organization) {
            try {
                $sent += $tenant->runFor($organization->id, fn (): int => DB::transaction(function () use ($organization, $postgres, $reminders): int {
                    $postgres->set($organization->id);

                    return $reminders->sendDue($organization->id);
                }));
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }
        $this->info("Reminders sent: {$sent}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
