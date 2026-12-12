<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Deadlines\DeadlineService;
use App\Models\Organization;
use App\Support\Brand;
use App\Support\Cast;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dnevna e-posta skolskim administratorima o rokovima polaznika koji su istekli ili istice uskoro; svaki rok jednom po stanju.
 * E-posta ne imenuje osjetljive tipove (ljekarsko uvjerenje), samo "rok" + polaznik + datum; detalji su u panelu.
 */
final class NotifyDeadlines extends Command
{
    protected $signature = 'deadlines:notify';

    protected $description = 'E-mail school admins about student deadlines that expired or expire soon';

    public function handle(TenantContext $tenant, SetsPostgresTenantVariable $postgres, DeadlineService $deadlines): int
    {
        if (! (config('reminders.deadlines.school_emails') || config('reminders.deadlines.guardian_emails')) || in_array(config('mail.default'), ['log', 'array'], true)) {
            $this->line('Deadline e-mails are disabled or no real mailer is configured.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = false;
        foreach (Organization::query()->where('status', 'active')->select(['id', 'public_name'])->lazyById() as $organization) {
            try {
                $sent += $tenant->runFor($organization->id, fn (): int => DB::transaction(function () use ($organization, $postgres, $deadlines): int {
                    $postgres->set($organization->id);

                    return $this->notify($deadlines, $organization->id, (string) $organization->public_name);
                }));
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }
        $this->info("Deadline notices sent: {$sent}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function notify(DeadlineService $deadlines, string $organizationId, string $school): int
    {
        // Obavijest skrbniku (uz zabiljezen pristanak) ima svoju zastavicu; obavijest skoli svoju.
        $guardians = config('reminders.deadlines.guardian_emails') ? $deadlines->notifyGuardians($organizationId, CarbonImmutable::now()) : 0;
        $notices = config('reminders.deadlines.school_emails') ? $deadlines->pendingSchoolNotices($organizationId) : [];
        if ($notices === []) {
            return $guardians;
        }

        $lines = [];
        foreach ($notices as $notice) {
            $deadline = $notice['deadline'];
            $kind = DeadlineService::isSensitive($deadline->kind) ? __('smart.deadline.generic') : __('smart.deadline.kind.'.$deadline->kind);
            $lines[] = $deadline->student->full_name.': '.$kind.' ('.__('smart.deadline.level.'.$notice['level']).' '.$deadline->due_on->format('d.m.Y.').')';
        }

        $emails = DB::table('organization_memberships')->join('users', 'users.id', '=', 'organization_memberships.user_id')
            ->where('organization_memberships.organization_id', $organizationId)->where('organization_memberships.role', 'school_admin')
            ->whereNotNull('users.email')->pluck('users.email')->unique();
        foreach ($emails as $email) {
            Mail::raw($school."\n\n".implode("\n", $lines)."\n\n".__('smart.deadline.mail_footer').Brand::signature(), static fn (Message $m) => $m->to(Cast::str($email))->subject((string) __('smart.deadline.mail_subject')));
        }
        $deadlines->markSchoolNotified($notices);

        return count($lines) + $guardians;
    }
}
