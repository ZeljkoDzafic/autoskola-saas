<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Middleware\SetUiLocale;
use App\Models\Lesson;
use App\Models\Organization;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class SendLessonReminders extends Command
{
    protected $signature = 'lessons:send-reminders';

    protected $description = 'Send opted-in operational reminders for upcoming driving lessons';

    public function handle(TenantContext $tenant, SetsPostgresTenantVariable $postgres): int
    {
        if (! config('training.lesson_reminders') || config('mail.default') !== 'smtp') {
            $this->line('Lesson reminders are disabled or SMTP is inactive.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = false;
        foreach (Organization::query()->where('status', 'active')->select(['id', 'public_name'])->lazyById() as $organization) {
            $ids = $tenant->runFor($organization->id, fn () => DB::transaction(function () use ($organization, $postgres) {
                $postgres->set($organization->id);

                return $this->eligible($organization->id)->orderBy('starts_at')->limit(100)->pluck('id');
            }));

            foreach ($ids as $id) {
                try {
                    $sent += (int) $tenant->runFor($organization->id, fn (): bool => DB::transaction(function () use ($organization, $postgres, $id): bool {
                        $postgres->set($organization->id);
                        $lesson = $this->eligible($organization->id)->whereKey($id)
                            ->with('enrollment.student.user')->lockForUpdate()->first();
                        $user = $lesson?->enrollment?->student?->user;
                        if ($lesson === null || $user === null || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                            return false;
                        }

                        $locale = in_array($user->locale, SetUiLocale::SUPPORTED, true) ? $user->locale : SetUiLocale::DEFAULT;
                        $time = $lesson->starts_at->setTimezone(config('app.timezone'))->format('d.m.Y. H:i T');
                        Mail::raw(
                            __('booking.mail_body', ['school' => $organization->public_name, 'time' => $time], $locale)."\n\n— ".config('app.name')." (".config('app.domain').")",
                            static fn ($message) => $message->to($user->email)->subject(__('booking.reminder', locale: $locale)),
                        );

                        DB::table('lessons')->where('organization_id', $organization->id)->where('id', $id)
                            ->update(['reminder_sent_for' => $lesson->starts_at]);
                        DB::table('access_audit_logs')->insert([
                            'acting_organization_id' => $organization->id, 'action' => 'lesson.reminder_sent',
                            'resource_type' => 'lesson', 'resource_id' => $id,
                        ]);

                        return true;
                    }));
                } catch (Throwable $exception) {
                    report($exception);
                    $failed = true;
                }
            }
        }

        $this->info("Lesson reminders sent: {$sent}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function eligible(string $organizationId): Builder
    {
        return Lesson::query()->where('organization_id', $organizationId)->where('lesson_status', 'scheduled')
            ->where('starts_at', '>', now())->where('starts_at', '<=', now()->addHours(24))
            ->whereRaw('reminder_sent_for IS DISTINCT FROM starts_at')
            ->whereHas('enrollment.student.user', fn (Builder $query): Builder => $query->whereNotNull('email'));
    }
}
