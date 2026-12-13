<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use App\Domain\Deadlines\DeadlineService;
use App\Enums\ExamType;
use App\Enums\LessonStatus;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\StudentDeadline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * ICS kalendar termina jednog polaznika (termini voznje, ispiti i otvoreni rokovi). Sadrzaj je namjerno minimalan:
 * vrsta termina i vrijeme, bez imena instruktora, vozila ni napomena, jer se kalendar cita kroz
 * tajnu vezu u aplikacijama trece strane.
 */
final class StudentCalendar
{
    /** Koliko dana unazad i unaprijed ulazi u kalendar. */
    private const int WINDOW_DAYS = 90;

    public static function issueToken(Student $student): string
    {
        $secret = Str::random(40);
        $student->forceFill(['calendar_token_hash' => hash('sha256', $secret)])->save();

        return $student->organization_id.'.'.$secret;
    }

    /** @return array{0: string, 1: string}|null organization id i tajni dio */
    public static function parseToken(string $token): ?array
    {
        [$organizationId, $secret] = array_pad(explode('.', $token, 2), 2, '');

        if (! Str::isUuid($organizationId) || ! preg_match('/^[A-Za-z0-9]{40}$/', $secret)) {
            return null;
        }

        return [$organizationId, $secret];
    }

    public static function render(Student $student, ?CarbonImmutable $now = null): string
    {
        $now ??= CarbonImmutable::now();
        $from = $now->subDays(self::WINDOW_DAYS);
        $to = $now->addDays(self::WINDOW_DAYS);
        $locale = $student->locale;

        /** @var list<list<string>> $events */
        $events = [];

        $lessons = Lesson::query()
            ->where('organization_id', $student->organization_id)
            ->whereHas('enrollment', fn ($query) => $query
                ->where('organization_id', $student->organization_id)
                ->where('student_id', $student->id))
            ->where('lesson_status', '!=', LessonStatus::Cancelled->value)
            ->whereBetween('starts_at', [$from, $to])
            ->orderBy('starts_at')->get();

        foreach ($lessons as $lesson) {
            $events[] = self::event('lesson-'.$lesson->id, __('booking.calendar.driving', [], $locale), $lesson->starts_at, $lesson->ends_at, $now);
        }

        $exams = Exam::query()
            ->where('organization_id', $student->organization_id)
            ->where('student_id', $student->id)
            ->whereBetween('scheduled_at', [$from, $to])
            ->orderBy('scheduled_at')->get();

        foreach ($exams as $exam) {
            $title = $exam->exam_type === ExamType::Theory
                ? __('booking.calendar.theory_exam', [], $locale)
                : __('booking.calendar.practical_exam', [], $locale);
            $events[] = self::event('exam-'.$exam->id, $title, $exam->scheduled_at, $exam->scheduled_at->addHour(), $now);
        }

        // Rokovi (otvoreni, bez onih vezanih za ispit jer ispit vec ulazi kao termin): cjelodnevni dogadjaj. Osjetljivi tipovi
        // (ljekarsko uvjerenje) se ne imenuju ni u kalendaru treće strane.
        $deadlines = StudentDeadline::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->whereNull('done_at')->whereNull('exam_id')->whereBetween('due_on', [$from->toDateString(), $to->toDateString()])->orderBy('due_on')->get();
        foreach ($deadlines as $deadline) {
            $title = DeadlineService::isSensitive($deadline->kind) ? __('smart.deadline.generic', [], $locale) : ($deadline->label ?: __('smart.deadline.kind.'.$deadline->kind, [], $locale));
            $events[] = self::allDayEvent('deadline-'.$deadline->id, Str::ucfirst((string) $title), $deadline->due_on, $now);
        }

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Vozačka//vozacka.net//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:'.self::escape(__('booking.calendar.name', [], $locale))];

        foreach ($events as $event) {
            array_push($lines, ...$event);
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    /** @return list<string> */
    private static function event(string $uid, string $summary, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $stamp): array
    {
        $format = static fn (CarbonImmutable $moment): string => $moment->utc()->format('Ymd\THis\Z');

        return [
            'BEGIN:VEVENT',
            'UID:'.$uid.'@vozacka.net',
            'DTSTAMP:'.$format($stamp),
            'DTSTART:'.$format($start),
            'DTEND:'.$format($end),
            'SUMMARY:'.self::escape($summary),
            'END:VEVENT',
        ];
    }

    /** @return list<string> */
    private static function allDayEvent(string $uid, string $summary, CarbonImmutable $day, CarbonImmutable $stamp): array
    {
        return [
            'BEGIN:VEVENT',
            'UID:'.$uid.'@vozacka.net',
            'DTSTAMP:'.$stamp->utc()->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$day->format('Ymd'),
            'DTEND;VALUE=DATE:'.$day->addDay()->format('Ymd'),
            'SUMMARY:'.self::escape($summary),
            'END:VEVENT',
        ];
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }

    /** RFC 5545: linije duze od 75 okteta se lome (nastavak pocinje razmakom). */
    private static function fold(string $line): string
    {
        $parts = [];

        while (strlen($line) > 75) {
            $cut = 75;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $parts[] = substr($line, 0, $cut);
            $line = ' '.substr($line, $cut);
        }
        $parts[] = $line;

        return implode("\r\n", $parts);
    }
}
