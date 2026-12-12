<?php

declare(strict_types=1);

namespace App\Domain\Deadlines;

use App\Domain\Guardians\GuardianAccess;
use App\Domain\Messaging\StudentMessenger;
use App\Http\Middleware\SetUiLocale;
use App\Mail\GuardianDeadlineNotice;
use App\Models\GuardianLink;
use App\Models\Student;
use App\Models\StudentDeadline;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Rokovi polaznika: stanje roka, nadzorna lista "istice uskoro" i podsjetnici.
 *
 * Stanje (izvedeno iz datuma, ne cuva se): done (zatvoren), expired (datum prosao), soon (unutar warning_days), ok.
 * Datumi i tipovi se unose rucno po skoli; sistem ne zna ni ne tvrdi koliko vazi koji dokument.
 * Podsjetnik polaznika je neutralan (bez tipa roka, zbog zdravstvenih podataka) i ide kroz StudentMessenger (kanali i pristanci).
 */
final class DeadlineService
{
    public function __construct(private readonly StudentMessenger $messenger) {}

    public static function warningDays(): int
    {
        return max(1, Cast::config('reminders.deadlines.warning_days', 30));
    }

    /** @return 'done'|'expired'|'soon'|'ok' */
    public static function status(StudentDeadline $deadline, ?CarbonInterface $today = null): string
    {
        if ($deadline->done_at !== null) {
            return 'done';
        }
        $today = ($today ?? today())->startOfDay();
        $due = CarbonImmutable::parse($deadline->due_on->toDateString())->startOfDay();

        return match (true) {
            $due->lt($today) => 'expired',
            $due->lte($today->addDays(self::warningDays())) => 'soon',
            default => 'ok',
        };
    }

    /** Preostali dani do roka (negativno = prosao). */
    public static function daysLeft(StudentDeadline $deadline, ?CarbonInterface $today = null): int
    {
        $today = ($today ?? today())->startOfDay();

        return (int) $today->diffInDays(CarbonImmutable::parse($deadline->due_on->toDateString())->startOfDay(), false);
    }

    /** Tipovi koji se ne imenuju u porukama (zdravstveni podatak). */
    public static function isSensitive(string $kind): bool
    {
        return in_array($kind, (array) config('reminders.deadlines.sensitive_kinds', []), true);
    }

    /**
     * Otvoreni rokovi koji su istekli ili istice uskoro, najhitniji prvi.
     *
     * @return Collection<int, StudentDeadline>
     */
    public function attention(string $organizationId, ?CarbonInterface $today = null, int $limit = 200): Collection
    {
        $today = ($today ?? today())->startOfDay();

        return StudentDeadline::query()->where('organization_id', $organizationId)->whereNull('done_at')
            ->where('due_on', '<=', $today->addDays(self::warningDays())->toDateString())
            ->with('student')->orderBy('due_on')->limit($limit)->get();
    }

    /** @return Collection<int, StudentDeadline> rokovi polaznika (za portal), otvoreni prvi po datumu */
    public function forStudent(Student $student, int $limit = 20): Collection
    {
        return StudentDeadline::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->orderByRaw('done_at IS NOT NULL')->orderBy('due_on')->limit($limit)->get();
    }

    /**
     * Podsjetnici polaznicima: jedan po roku za najmanji prozor (npr. 7 ili 1 dan) koji obuhvata preostale dane.
     * Idempotentno kroz dedupe_key (rok + datum + prozor); pomjeren rok dobija nove podsjetnike.
     *
     * @return int broj poslanih poruka
     */
    public function remindStudents(string $organizationId, CarbonImmutable $now): int
    {
        $windows = Cast::configInts('reminders.deadlines.student_reminder_days');
        if ($windows === []) {
            return 0;
        }
        sort($windows);
        $today = $now->setTimezone(config()->string('app.timezone'))->startOfDay();
        $sent = 0;
        $deadlines = StudentDeadline::query()->where('organization_id', $organizationId)->whereNull('done_at')
            ->where('due_on', '>=', $today->toDateString())->where('due_on', '<=', $today->addDays(max($windows))->toDateString())
            ->with('student')->limit(1000)->get();

        foreach ($deadlines as $deadline) {
            $left = self::daysLeft($deadline, $today);
            $window = null;
            foreach ($windows as $w) {
                if ($left <= $w) {
                    $window = $w;
                    break;
                }
            }
            $student = $deadline->student;
            if ($window === null) {
                continue;
            }
            $sent += (int) $this->messenger->send(
                $student, 'deadline_due', ['date' => $deadline->due_on->format('d.m.Y.'), 'days' => (string) $left, 'url' => route('student.portal')],
                'deadline:'.$deadline->id.':'.$deadline->due_on->toDateString().':'.$window,
            );
        }

        return $sent;
    }

    /**
     * Obavijest skrbniku maloljetnog polaznika: samo za aktivnu vezu sa zabiljezenim pristankom (`notify_deadlines`) i upisanom e-mail
     * adresom, i samo dok je polaznik jos maloljetan. Jednom po roku i datumu (`guardian_notified_at`), kad rok upadne u najmanji prozor
     * podsjetnika. Poruka je neutralna: bez vrste roka (zdravstveni podatak), samo ime polaznika i datum.
     *
     * @return int broj poslanih e-poruka
     */
    public function notifyGuardians(string $organizationId, CarbonImmutable $now): int
    {
        $windows = Cast::configInts('reminders.deadlines.student_reminder_days');
        if ($windows === []) {
            return 0;
        }
        $today = $now->setTimezone(config()->string('app.timezone'))->startOfDay();
        $deadlines = StudentDeadline::query()->where('organization_id', $organizationId)->whereNull('done_at')->whereNull('guardian_notified_at')
            ->where('due_on', '>=', $today->toDateString())->where('due_on', '<=', $today->addDays(max($windows))->toDateString())
            ->with('student')->limit(1000)->get();

        $sent = 0;
        foreach ($deadlines as $deadline) {
            $student = $deadline->student;
            if (! GuardianAccess::isMinor($student)) {
                continue;
            }
            $links = GuardianLink::query()->where('organization_id', $organizationId)->where('student_id', $student->id)->where('notify_deadlines', true)
                ->whereNull('revoked_at')->where('expires_at', '>', $now)->whereNotNull('guardian_email')->get();
            if ($links->isEmpty()) {
                continue;
            }
            $locale = in_array($student->locale, SetUiLocale::SUPPORTED, true) ? $student->locale : SetUiLocale::DEFAULT;
            foreach ($links as $link) {
                Mail::to((string) $link->guardian_email)->send(new GuardianDeadlineNotice($student->first_name, $deadline->due_on->format('d.m.Y.'), $locale));
                $sent++;
            }
            $deadline->forceFill(['guardian_notified_at' => $now])->save();
        }

        return $sent;
    }

    /**
     * Obavijest skoli: rokovi koji su prosli ili uskoro istice, jednom po stanju (soon -> expired salje novu obavijest).
     * Vraca linije za e-postu; stanje obavijesti se biljezi na roku (bez audit buke, direktan upit).
     *
     * @return list<array{deadline: StudentDeadline, level: 'soon'|'expired'}>
     */
    public function pendingSchoolNotices(string $organizationId, ?CarbonInterface $today = null): array
    {
        $notices = [];
        foreach ($this->attention($organizationId, $today) as $deadline) {
            $level = self::status($deadline, $today) === 'expired' ? 'expired' : 'soon';
            if ($deadline->school_notified_level !== $level) {
                $notices[] = ['deadline' => $deadline, 'level' => $level];
            }
        }

        return $notices;
    }

    /** @param list<array{deadline: StudentDeadline, level: 'soon'|'expired'}> $notices */
    public function markSchoolNotified(array $notices): void
    {
        foreach ($notices as $notice) {
            DB::table('student_deadlines')->where('organization_id', $notice['deadline']->organization_id)->where('id', $notice['deadline']->id)
                ->update(['school_notified_level' => $notice['level'], 'school_notified_at' => now()]);
        }
    }
}
