<x-layouts.app :title="__('instructor.title')" manifest="instructor-manifest.webmanifest">
    <main class="shell portal-content instructor-day" id="main">
        <header class="portal-header">
            <a href="{{ route('instructor.day') }}">{{ __('instructor.title') }}</a>
            <form method="post" action="{{ route('logout') }}" style="display:inline">@csrf<button class="button button-outline" type="submit">{{ __('landing.logout') }}</button></form>
        </header>
        <h1>{{ $day->locale(app()->getLocale())->translatedFormat('l, d.m.Y.') }}</h1>
        <nav class="slot-row">
            <a class="button button-outline" href="{{ route('instructor.day', ['date' => $day->subWeek()->toDateString()]) }}">&larr; {{ __('instructor.prev_week') }}</a>
            <a class="button button-outline" href="{{ route('instructor.day') }}">{{ __('instructor.today') }}</a>
            <a class="button button-outline" href="{{ route('instructor.day', ['date' => $day->addWeek()->toDateString()]) }}">{{ __('instructor.next_week') }} &rarr;</a>
        </nav>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

        <div class="slot-row" role="tablist">
            @foreach (range(0, 6) as $i)
                @php $d = $weekStart->addDays($i); @endphp
                <a class="button {{ $d->isSameDay($day) ? 'button-accent' : 'button-outline' }}" href="{{ route('instructor.day', ['date' => $d->toDateString()]) }}">{{ $d->format('D d.') }}</a>
            @endforeach
        </div>

        @php
            $minutesOf = fn ($t) => (int) $t->setTimezone($tz)->format('G') * 60 + (int) $t->setTimezone($tz)->format('i');
            $items = collect();
            foreach ($lessons->filter(fn ($l) => $l->starts_at->setTimezone($tz)->isSameDay($day)) as $l) {
                $items->push(['from' => $minutesOf($l->starts_at), 'to' => $minutesOf($l->ends_at), 'status' => $l->lesson_status->value, 'title' => $l->enrollment?->student?->full_name, 'meta' => $l->vehicle?->license_plate, 'sign' => $l->lesson_status->value]);
            }
            foreach ($classes->filter(fn ($c) => $c->starts_at->setTimezone($tz)->isSameDay($day)) as $c) {
                $items->push(['from' => $minutesOf($c->starts_at), 'to' => $minutesOf($c->ends_at), 'status' => 'theory', 'title' => $c->title, 'meta' => __('landing.theory'), 'sign' => 'scheduled']);
            }
            foreach ($exams->filter(fn ($e) => $e->scheduled_at->setTimezone($tz)->isSameDay($day)) as $e) {
                $items->push(['from' => $minutesOf($e->scheduled_at), 'to' => $minutesOf($e->scheduled_at) + 60, 'status' => $e->exam_status->value, 'title' => $e->student?->full_name, 'meta' => __('portal.exam_type.'.$e->exam_type->value), 'sign' => $e->exam_status->value]);
            }
            $items = $items->sortBy('from')->values();
            $startHour = $items->isEmpty() ? 8 : max(0, intdiv($items->min('from'), 60) - 1);
            $endHour = $items->isEmpty() ? 18 : min(24, intdiv($items->max('to') + 59, 60) + 1);
            $hour = 64;
            $laneEnds = [];
            $items = $items->map(function ($item) use (&$laneEnds) {
                foreach ($laneEnds as $i => $end) {
                    if ($end <= $item['from']) { $laneEnds[$i] = $item['to']; return $item + ['lane' => $i]; }
                }
                $laneEnds[] = $item['to'];
                return $item + ['lane' => count($laneEnds) - 1];
            });
            $laneCount = max(1, count($laneEnds));
            $nowMinutes = $day->isToday() ? $minutesOf(now()) : null;
        @endphp
        <div class="timeline" style="--hour: {{ $hour }}px; --rows: {{ ($endHour - $startHour) * $hour }}px" role="list" aria-label="{{ __('instructor.title') }}">
            <div class="timeline-hours" aria-hidden="true">
                @foreach (range($startHour, $endHour) as $h)<span style="top: {{ ($h - $startHour) * $hour }}px">{{ sprintf('%02d:00', $h) }}</span>@endforeach
            </div>
            <div class="timeline-road">
                @foreach ($items as $item)
                    <div class="timeline-block is-{{ $item['status'] }}" role="listitem" style="top: {{ ($item['from'] / 60 - $startHour) * $hour }}px; height: {{ max(66, ($item['to'] - $item['from']) / 60 * $hour - 3) }}px; left: calc(6px + {{ $item['lane'] }} * (100% - 6px) / {{ $laneCount }}); width: calc((100% - 6px) / {{ $laneCount }} - 4px)">
                        <strong>{{ sprintf('%02d:%02d', intdiv($item['from'], 60), $item['from'] % 60) }}–{{ sprintf('%02d:%02d', intdiv($item['to'], 60) % 24, $item['to'] % 60) }}</strong>
                        <span>{{ $item['title'] }}@if ($item['meta']) · {{ $item['meta'] }}@endif</span>
                        <x-sign :status="$item['sign']">{{ __('portal.status.'.($item['status'] === 'theory' ? 'scheduled' : $item['status'])) }}</x-sign>
                    </div>
                @endforeach
                @if ($nowMinutes !== null && $nowMinutes / 60 >= $startHour && $nowMinutes / 60 <= $endHour)
                    <div class="timeline-now" style="top: {{ ($nowMinutes / 60 - $startHour) * $hour }}px" aria-hidden="true"></div>
                @endif
            </div>
        </div>
        <i class="road-line divider" aria-hidden="true"></i>

        <h2>{{ __('instructor.lessons') }}</h2>
        @forelse ($lessons->filter(fn ($l) => $l->starts_at->setTimezone($tz)->isSameDay($day)) as $lesson)
            <article class="feature-card">
                <strong>{{ $lesson->starts_at->setTimezone($tz)->format('H:i') }} - {{ $lesson->ends_at->setTimezone($tz)->format('H:i') }}</strong>
                · {{ $lesson->enrollment?->student?->full_name }} · {{ $lesson->vehicle?->license_plate }}
                @php($level = $readiness[$lesson->enrollment?->student_id] ?? null)
                @if ($level)<x-sign :tone="['ready' => 'ok', 'almost' => 'info', 'practice' => 'warn', 'insufficient' => 'neutral'][$level]" title="{{ __('smart.readiness.disclaimer') }}">{{ __('smart.readiness.short') }}: {{ __('smart.readiness.level.'.$level) }}</x-sign>@endif
                <small>({{ __('portal.status.'.$lesson->lesson_status->value) }}@if ($lesson->attendance_status !== 'pending'), {{ __('practice.attendance.'.$lesson->attendance_status) }}@endif)</small>
                @if ($lesson->starts_at <= now() && in_array($lesson->lesson_status->value, ['scheduled', 'in_progress', 'completed', 'no_show'], true))
                    <form method="post" action="{{ route('instructor.lesson.record', $lesson->id) }}" class="learner-login">
                        @csrf
                        <label>{{ __('practice.fields.attendance_status') }}
                            <select name="attendance_status" required>
                                @foreach (['present', 'absent', 'excused'] as $s) <option value="{{ $s }}" @selected($lesson->attendance_status === $s)>{{ __('practice.attendance.'.$s) }}</option> @endforeach
                            </select>
                        </label>
                        <label>{{ __('registers.lesson.training_unit') }} <input type="text" name="training_unit" maxlength="200" value="{{ $lesson->training_unit }}"></label>
                        <label>{{ __('registers.lesson.km_start') }} <input type="number" name="km_start" min="0" inputmode="numeric" value="{{ $lesson->km_start }}"></label>
                        <label>{{ __('registers.lesson.km_end') }} <input type="number" name="km_end" min="0" inputmode="numeric" value="{{ $lesson->km_end }}"></label>
                        <label>{{ __('practice.fields.notes') }} <textarea name="notes" maxlength="4000">{{ $lesson->notes }}</textarea></label>
                        <fieldset class="skill-rating">
                            <legend>{{ __('wave4.skills.rate') }}</legend>
                            @foreach (\App\Domain\Skills\SkillRatings::skillsFor($lesson->enrollment->category) as $skill)
                                <label>{{ __('wave4.skills.names.'.$skill) }}
                                    <select name="skills[{{ $skill }}]">
                                        <option value="">-</option>
                                        @foreach ([0, 1, 2] as $level) <option value="{{ $level }}" @selected(($skillLevels[$lesson->id][$skill] ?? null) === $level)>{{ __('wave4.skills.level.'.$level) }}</option> @endforeach
                                    </select>
                                </label>
                            @endforeach
                        </fieldset>
                        <button class="button button-accent" type="submit">{{ __('instructor.record') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="portal-empty">{{ __('portal.empty') }}</p>
        @endforelse

        <h2>{{ __('instructor.theory') }}</h2>
        @forelse ($classes->filter(fn ($c) => $c->starts_at->setTimezone($tz)->isSameDay($day)) as $class)
            <article class="feature-card">
                <strong>{{ $class->starts_at->setTimezone($tz)->format('H:i') }} - {{ $class->ends_at->setTimezone($tz)->format('H:i') }}</strong> · {{ $class->title }}
                <form method="post" action="{{ route('instructor.theory.record', $class->id) }}" class="learner-login">
                    @csrf
                    @foreach ($attendees[$class->id] ?? [] as $attendee)
                        <label>{{ $attendee->student?->full_name }}
                            <select name="attendance[{{ $attendee->id }}]">
                                @foreach (['pending', 'present', 'absent', 'excused'] as $s) <option value="{{ $s }}" @selected($attendee->attendance_status === $s)>{{ __('practice.attendance.'.$s) }}</option> @endforeach
                            </select>
                        </label>
                    @endforeach
                    <button class="button button-accent" type="submit">{{ __('instructor.record') }}</button>
                </form>
            </article>
        @empty
            <p class="portal-empty">{{ __('portal.empty') }}</p>
        @endforelse

        <h2>{{ __('instructor.exams') }}</h2>
        @forelse ($exams->filter(fn ($e) => $e->scheduled_at->setTimezone($tz)->isSameDay($day)) as $exam)
            <p>{{ $exam->scheduled_at->setTimezone($tz)->format('H:i') }} · {{ __('portal.exam_type.'.$exam->exam_type->value) }} · {{ $exam->student?->full_name }}</p>
        @empty
            <p class="portal-empty">{{ __('portal.empty') }}</p>
        @endforelse

        <h2>{{ __('instructor.week') }}</h2>
        <p>{{ __('instructor.week_summary', ['lessons' => $lessons->count(), 'classes' => $classes->count(), 'exams' => $exams->count()]) }}</p>
    </main>
</x-layouts.app>
