<?php

declare(strict_types=1);

namespace App\Http\Controllers\Instructor;

use App\Domain\Skills\SkillRatings;
use App\Domain\Training\ExamReadiness;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use App\Support\Authorization\InstructorScope;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Mobilni pogled instruktora: moj dan i sedmica, prisustvo, biljeske o voznji i evidencija odrzanog termina.
 * Sve se filtrira po instruktoru vezanom za prijavljenog korisnika; tudji termini se ne ucitavaju ni ne mijenjaju.
 */
final class MyDay
{
    public function index(Request $request)
    {
        $user = $request->user();
        $instructorId = InstructorScope::instructorId($user);
        abort_if($instructorId === null, 403);
        $orgId = app(TenantContext::class)->id();

        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $tz = (string) config('app.timezone');
        $day = CarbonImmutable::parse($request->query('date', now($tz)->toDateString()), $tz)->startOfDay();
        $weekStart = $day->startOfWeek();
        $weekEnd = $weekStart->addDays(7);

        $lessons = Lesson::query()->where('organization_id', $orgId)->where('instructor_id', $instructorId)
            ->where('starts_at', '>=', $weekStart)->where('starts_at', '<', $weekEnd)
            ->where('lesson_status', '!=', 'cancelled')->with(['enrollment.student', 'vehicle'])->orderBy('starts_at')->get();
        $classes = TheoryClass::query()->where('organization_id', $orgId)->where('instructor_id', $instructorId)
            ->where('starts_at', '>=', $weekStart)->where('starts_at', '<', $weekEnd)->orderBy('starts_at')->get();
        $attendees = TheoryClassAttendee::query()->where('organization_id', $orgId)->whereIn('theory_class_id', $classes->pluck('id'))->with('student')->get()->groupBy('theory_class_id');
        $exams = Exam::query()->where('organization_id', $orgId)->where('instructor_id', $instructorId)
            ->where('scheduled_at', '>=', $weekStart)->where('scheduled_at', '<', $weekEnd)->with('student')->orderBy('scheduled_at')->get();

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $user->id, 'acting_organization_id' => $orgId, 'action' => 'instructor.day_viewed',
            'resource_type' => 'instructor', 'resource_id' => $instructorId, 'context' => json_encode(['date' => $day->toDateString()], JSON_THROW_ON_ERROR),
        ]);

        // Indikator spremnosti za teorijski ispit uz polaznika (procjena na osnovu vjezbi, nije garancija); samo polaznici termina tog dana.
        $readiness = [];
        $readinessService = app(ExamReadiness::class);
        foreach ($lessons as $lesson) {
            $student = $lesson->enrollment->student;
            if (count($readiness) >= 30 || ! $lesson->starts_at->setTimezone($tz)->isSameDay($day) || array_key_exists($student->id, $readiness)) {
                continue;
            }
            $readiness[$student->id] = $readinessService->overall($student);
        }

        $skillLevels = [];
        $ratings = app(SkillRatings::class);
        foreach ($lessons as $lesson) {
            if ($lesson->starts_at->setTimezone($tz)->isSameDay($day)) {
                $skillLevels[$lesson->id] = $ratings->forLesson($lesson);
            }
        }

        return view('instructor.day', compact('day', 'weekStart', 'lessons', 'classes', 'attendees', 'exams', 'tz', 'readiness', 'skillLevels'));
    }

    public function recordLesson(Request $request, string $lesson): RedirectResponse
    {
        $record = Lesson::query()->where('organization_id', app(TenantContext::class)->id())->findOrFail($lesson);
        Gate::authorize('record', $record);
        abort_unless($record->instructor_id === InstructorScope::instructorId($request->user()), 403);
        abort_unless(in_array($record->lesson_status->value, ['scheduled', 'in_progress', 'completed', 'no_show'], true) && $record->starts_at <= now(), 422);

        $data = $request->validate([
            'attendance_status' => ['required', Rule::in(['present', 'absent', 'excused'])],
            'training_unit' => ['nullable', 'string', 'max:200'],
            'km_start' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'km_end' => ['nullable', 'integer', 'min:0', 'max:9999999', 'gte:km_start'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'skills' => ['nullable', 'array', 'max:20'],
            'skills.*' => ['nullable', Rule::in(['0', '1', '2'])],
        ]);

        $record->forceFill([
            'attendance_status' => $data['attendance_status'],
            'lesson_status' => $data['attendance_status'] === 'present' ? 'completed' : 'no_show',
            'training_unit' => $data['training_unit'] ?? null, 'km_start' => $data['km_start'] ?? null,
            'km_end' => $data['km_end'] ?? null, 'notes' => $data['notes'] ?? null,
        ])->save();
        /** @var array<string, mixed> $skills */
        $skills = (array) ($data['skills'] ?? []);
        app(SkillRatings::class)->rate($record, $skills, $request->user()?->id);

        return back(status: 303)->with('status', __('instructor.saved'));
    }

    public function recordTheory(Request $request, string $class): RedirectResponse
    {
        $record = TheoryClass::query()->where('organization_id', app(TenantContext::class)->id())->findOrFail($class);
        Gate::authorize('record', $record);
        abort_unless($record->instructor_id === InstructorScope::instructorId($request->user()), 403);

        $data = $request->validate([
            'attendance' => ['required', 'array', 'max:200'],
            'attendance.*' => ['required', Rule::in(['present', 'absent', 'excused'])],
        ]);
        foreach ($data['attendance'] as $attendeeId => $status) {
            TheoryClassAttendee::query()->where('organization_id', $record->organization_id)->where('theory_class_id', $record->id)
                ->whereKey($attendeeId)->first()?->forceFill(['attendance_status' => $status])->save();
        }

        return back(status: 303)->with('status', __('instructor.saved'));
    }
}
