<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\ConsentService;
use App\Domain\Messaging\Linking\LinkCodes;
use App\Domain\Scheduling\SelfBooking\BookingRejected;
use App\Domain\Scheduling\SelfBooking\SelfBookingService;
use App\Domain\Scheduling\SelfBooking\SlotFinder;
use App\Domain\Scheduling\SelfBooking\WaitlistService;
use App\Models\BookingSetting;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonWaitlistEntry;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class SelfBooking
{
    public function index(Request $request, SlotFinder $finder)
    {
        $student = $this->student($request);
        $orgId = $student->organization_id;
        $settings = BookingSetting::forOrganization($orgId);
        $enrollments = Enrollment::query()->where('organization_id', $orgId)->where('student_id', $student->id)->where('status', 'active')->get();
        $enrollment = $enrollments->firstWhere('id', $request->query('enrollment')) ?? $enrollments->first();

        $slots = $settings->self_booking_enabled && $enrollment !== null ? array_slice($finder->find($enrollment, $settings), 0, 60) : [];
        $lessons = Lesson::query()->where('organization_id', $orgId)->whereIn('lesson_status', ['scheduled', 'pending_approval'])
            ->where('starts_at', '>', now())->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))
            ->with('instructor')->orderBy('starts_at')->get();
        $notified = LessonWaitlistEntry::query()->where('organization_id', $orgId)->where('student_id', $student->id)->where('status', 'notified')->exists();
        $reschedule = $lessons->firstWhere('id', $request->query('reschedule'));

        return view('student.self-booking', compact('settings', 'enrollments', 'enrollment', 'slots', 'lessons', 'notified', 'reschedule'));
    }

    public function store(Request $request, SelfBookingService $service): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'uuid'], 'instructor_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date'], 'reschedule' => ['nullable', 'uuid'],
        ]);
        $student = $this->student($request);
        $startsAt = CarbonImmutable::parse($data['starts_at']);

        return $this->run(function () use ($service, $student, $data, $startsAt): string {
            if (! empty($data['reschedule'])) {
                $lesson = Lesson::query()->where('organization_id', $student->organization_id)->findOrFail($data['reschedule']);
                $service->reschedule($student, $lesson, $data['instructor_id'], $startsAt);

                return 'rescheduled';
            }
            $service->book($student, $data['enrollment_id'], $data['instructor_id'], $startsAt);

            return 'booked';
        });
    }

    public function cancel(Request $request, string $lesson, SelfBookingService $service): RedirectResponse
    {
        $student = $this->student($request);

        return $this->run(function () use ($service, $student, $lesson): string {
            $service->cancel($student, Lesson::query()->where('organization_id', $student->organization_id)->findOrFail($lesson));

            return 'cancelled';
        });
    }

    public function waitlist(Request $request, WaitlistService $waitlist): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'uuid'], 'window_from' => ['required', 'date'], 'window_to' => ['required', 'date', 'after:window_from'],
        ]);
        $student = $this->student($request);

        return $this->run(function () use ($waitlist, $student, $data): string {
            $waitlist->join($student, $data['enrollment_id'], CarbonImmutable::parse($data['window_from']), CarbonImmutable::parse($data['window_to']));

            return 'waitlist.joined';
        });
    }

    public function channels(Request $request, ConsentService $consents): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(ConsentService::CHANNELS)], 'action' => ['required', 'in:in,out'],
            'address' => ['nullable', 'string', 'max:100'],
        ]);
        $student = $this->student($request);
        try {
            $data['action'] === 'in'
                ? $consents->optIn($student, $data['channel'], $data['address'] ?? null)
                : $consents->optOut($student, $data['channel']);
        } catch (\InvalidArgumentException) {
            return back()->withErrors(['address' => __('messaging.prefs.address')]);
        }

        return to_route('student.booking.index', status: 303)->with('status', __('messaging.prefs.saved'));
    }

    /** Poveznica za vezivanje Telegram/Viber naloga preko bota (T-28); prikazuje se jednom, vrijedi 15 minuta. */
    public function link(Request $request, ChannelRegistry $channels, LinkCodes $links): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['telegram', 'viber'])]]);
        $student = $this->student($request);
        $channel = is_string($data['channel']) ? $data['channel'] : '';
        $url = $channels->get($channel)->isUsable() ? $links->deepLink($channel, $links->issue($student, $channel)) : null;
        if ($url === null) {
            return back()->withErrors(['address' => __('messaging.prefs.link_unavailable')]);
        }

        return to_route('student.booking.index', status: 303)->with('link_url', $url)->with('link_channel', $channel);
    }

    private function run(callable $work): RedirectResponse
    {
        try {
            return to_route('student.booking.index', status: 303)->with('status', __('selfbooking.'.$work()));
        } catch (BookingRejected $e) {
            return to_route('student.booking.index', status: 303)->withErrors(['booking' => __('selfbooking.errors.'.$e->reason)]);
        }
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())
            ->where('user_id', $request->user()->id)->firstOrFail();
    }
}
