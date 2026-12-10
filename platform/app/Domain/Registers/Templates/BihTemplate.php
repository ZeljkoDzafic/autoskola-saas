<?php

declare(strict_types=1);

namespace App\Domain\Registers\Templates;

use App\Domain\Registers\RegisterDocument;
use App\Domain\Registers\RegisterStamp;
use App\Domain\Registers\RegisterTemplate;
use App\Models\Enrollment;
use App\Models\EnrollmentRegisterEntry;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\RegisterSetting;
use App\Models\Student;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Evidencije po Pravilniku o osposobljavanju za vozača motornih vozila (Sl. glasnik BiH 46/12, 12/18, 74/18, 16/21):
 * matična knjiga (čl. 29 st. 1, polja a-h), dnevnik o izvođenju nastave (čl. 15, Prilog 6) i dnevnik rada
 * instruktora vožnje (čl. 16, Prilog 7). Kolone prate redoslijed iz teksta Pravilnika; izlaz je INTERNA evidencija iz
 * podataka sistema i NIJE službeni obrazac (obrasce izdaje nadležni organ, čl. 31 st. 1). Pravno nepotvrđeno.
 */
final class BihTemplate implements RegisterTemplate
{
    public function code(): string
    {
        return 'BA-46/12';
    }

    public function matricnaKnjiga(string $organizationId, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument
    {
        $enrollments = Enrollment::query()->where('organization_id', $organizationId)
            ->where('enrolled_on', '>=', $from->startOfDay())->where('enrolled_on', '<', $to->addDay()->startOfDay())
            ->with('student')->get();
        $entries = EnrollmentRegisterEntry::query()->where('organization_id', $organizationId)
            ->whereIn('enrollment_id', $enrollments->pluck('id'))->get()->keyBy('enrollment_id');

        $rows = $enrollments->sortBy(fn (Enrollment $e): array => [$entries[$e->id]->register_number ?? PHP_INT_MAX, $e->enrolled_on->timestamp])
            ->map(function (Enrollment $enrollment) use ($entries): array {
                $entry = $entries[$enrollment->id] ?? null;
                $student = $enrollment->student;

                return [
                    $entry !== null ? (string) $entry->register_number : '',
                    trim(($student?->last_name ?? '').', '.($entry?->father_name ?? '').', '.($student?->first_name ?? ''), ', '),
                    $student?->date_of_birth?->format('d.m.Y.') ?? '',
                    trim(($entry?->medical_certificate_number ?? '').' '.($entry?->medical_certificate_issuer ?? '')),
                    $this->dated($entry?->theory_certificate_date, $entry?->theory_certificate_number),
                    $this->dated($entry?->first_aid_certificate_date, $entry?->first_aid_certificate_number),
                    $this->dated($entry?->driving_certificate_date, $entry?->driving_certificate_number),
                    (string) ($entry?->remark ?? ''),
                ];
            })->values()->all();

        return new RegisterDocument(
            type: 'matricna',
            templateCode: $this->code(),
            title: (string) __('registers.matricna.title'),
            stamp: RegisterStamp::for($organizationId),
            header: $this->header($organizationId, $from, $to),
            sections: [[
                'title' => null,
                'columns' => array_map(fn (string $k): string => (string) __('registers.matricna.columns.'.$k), ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h']),
                'rows' => $rows,
            ]],
            notes: [(string) __('registers.matricna.note')],
        );
    }

    public function theoryDiary(string $organizationId, ?string $groupLabel, CarbonImmutable $from, CarbonImmutable $to): RegisterDocument
    {
        $classes = TheoryClass::query()->where('organization_id', $organizationId)
            ->where('starts_at', '>=', $from->startOfDay())->where('starts_at', '<', $to->addDay()->startOfDay())
            ->when($groupLabel !== null, fn ($q) => $q->where('group_label', $groupLabel))
            ->orderBy('starts_at')->with('instructor')->get();
        $attendees = TheoryClassAttendee::query()->where('organization_id', $organizationId)
            ->whereIn('theory_class_id', $classes->pluck('id'))->with('student')->get();
        $entries = EnrollmentRegisterEntry::query()->where('organization_id', $organizationId)->get();
        $enrollments = Enrollment::query()->where('organization_id', $organizationId)
            ->whereIn('student_id', $attendees->pluck('student_id')->unique())->get()->groupBy('student_id');

        $candidates = $attendees->pluck('student')->filter()->unique('id')->sortBy('last_name')->values();
        $candidateRows = [];
        foreach ($candidates as $i => $student) {
            /** @var Student $student */
            $enrollment = $enrollments[$student->id][0] ?? null;
            $entry = $enrollment !== null ? $entries->firstWhere('enrollment_id', $enrollment->id) : null;
            $candidateRows[] = [
                (string) ($i + 1), $student->last_name.' '.$student->first_name,
                trim(($student->date_of_birth?->format('d.m.Y.') ?? '').' '.($entry?->birth_place ?? '')),
                (string) ($entry?->residence_address ?? ''), (string) ($enrollment?->category ?? ''), '', '',
            ];
        }

        $sessionRows = [];
        foreach ($classes as $i => $class) {
            $absent = $attendees->where('theory_class_id', $class->id)->whereIn('attendance_status', ['absent', 'excused'])
                ->map(fn (TheoryClassAttendee $a): string => $a->student?->last_name.' '.$a->student?->first_name)->values()->implode('; ');
            $sessionRows[] = [
                $class->starts_at->setTimezone((string) config('app.timezone'))->format('d.m.Y.'),
                $class->starts_at->setTimezone((string) config('app.timezone'))->format('H:i').' - '.$class->ends_at->setTimezone((string) config('app.timezone'))->format('H:i'),
                $class->title, $absent, $absent === '' ? '' : (string) ($i + 1), '',
            ];
        }

        $teachers = $classes->pluck('instructor.display_name')->filter()->unique()->values()->implode(', ');

        return new RegisterDocument(
            type: 'teorija',
            templateCode: $this->code(),
            title: (string) __('registers.theory.title'),
            stamp: RegisterStamp::for($organizationId),
            header: [
                ...$this->header($organizationId, $from, $to),
                [(string) __('registers.theory.group'), $groupLabel ?? ''],
                [(string) __('registers.theory.subject'), (string) __('registers.theory.subject_value')],
                [(string) __('registers.theory.teachers'), $teachers],
            ],
            sections: [
                ['title' => (string) __('registers.theory.candidates'), 'columns' => array_map(fn (string $k): string => (string) __('registers.theory.candidate_columns.'.$k), ['1', '2', '3', '4', '5', '6', '7']), 'rows' => $candidateRows],
                ['title' => (string) __('registers.theory.sessions'), 'columns' => array_map(fn (string $k): string => (string) __('registers.theory.session_columns.'.$k), ['1', '2', '3', '4', '5', '6']), 'rows' => $sessionRows],
            ],
            notes: [(string) __('registers.theory.note')],
        );
    }

    public function instructorDiary(string $organizationId, string $instructorId, CarbonImmutable $from, CarbonImmutable $to, ?string $enrollmentId = null): RegisterDocument
    {
        $instructor = Instructor::query()->where('organization_id', $organizationId)->findOrFail($instructorId);
        $minutes = RegisterSetting::forOrganization($organizationId)->class_hour_minutes;
        $lessons = Lesson::query()->where('organization_id', $organizationId)->where('instructor_id', $instructor->id)
            ->where('lesson_status', 'completed')->whereNotIn('attendance_status', ['absent', 'excused'])
            ->where('starts_at', '>=', $from->startOfDay())->where('starts_at', '<', $to->addDay()->startOfDay())
            ->when($enrollmentId !== null, fn ($q) => $q->where('enrollment_id', $enrollmentId))
            ->with(['enrollment.student', 'vehicle'])->orderBy('starts_at')->get();

        $tz = (string) config('app.timezone');
        $rows = $lessons->map(function (Lesson $lesson) use ($minutes, $tz): array {
            $length = $lesson->starts_at->diffInMinutes($lesson->ends_at);

            return [
                $lesson->starts_at->setTimezone($tz)->format('d.m.Y.'),
                trim(($lesson->enrollment?->student?->last_name ?? '').' '.($lesson->enrollment?->student?->first_name ?? '')),
                (string) ($lesson->training_unit ?? $lesson->notes ?? ''),
                (string) ($lesson->vehicle?->license_plate ?? ''),
                $lesson->km_start !== null ? (string) $lesson->km_start : '',
                $lesson->km_end !== null ? (string) $lesson->km_end : '',
                $lesson->starts_at->setTimezone($tz)->format('H:i').' - '.$lesson->ends_at->setTimezone($tz)->format('H:i'),
                rtrim(rtrim(number_format($length / $minutes, 2, '.', ''), '0'), '.'),
                '',
            ];
        })->values()->all();

        $school = Organization::query()->whereKey($organizationId)->value('legal_name') ?? '';

        return new RegisterDocument(
            type: 'instruktor',
            templateCode: $this->code(),
            title: (string) __('registers.instructor.title'),
            stamp: RegisterStamp::for($organizationId),
            header: [
                [(string) __('registers.school'), (string) $school],
                [(string) __('registers.instructor.instructor'), trim($instructor->display_name.' '.($instructor->license_number ? '('.$instructor->license_number.')' : ''))],
                [(string) __('registers.instructor.head'), ''],
                [(string) __('registers.period'), $from->format('d.m.Y.').' - '.$to->format('d.m.Y.')],
            ],
            sections: [[
                'title' => null,
                'columns' => array_map(fn (string $k): string => (string) __('registers.instructor.columns.'.$k), ['1', '2', '3', '4', '5', '6', '7', '8', '9']),
                'rows' => $rows,
            ]],
            notes: [(string) __('registers.instructor.note', ['minutes' => $minutes])],
        );
    }

    /** @return list<array{0: string, 1: string}> */
    private function header(string $organizationId, CarbonInterface $from, CarbonInterface $to): array
    {
        return [
            [(string) __('registers.school'), (string) (Organization::query()->whereKey($organizationId)->value('legal_name') ?? '')],
            [(string) __('registers.period'), $from->format('d.m.Y.').' - '.$to->format('d.m.Y.')],
        ];
    }

    private function dated(?CarbonInterface $date, ?string $number): string
    {
        return trim(($date?->format('d.m.Y.') ?? '').' '.($number !== null && $number !== '' ? '#'.$number : ''));
    }
}
