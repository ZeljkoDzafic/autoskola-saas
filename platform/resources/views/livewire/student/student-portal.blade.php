<main class="shell portal-content" id="main">
    <header class="portal-header">
        <a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
        </form>
    </header>
    <nav class="portal-nav" aria-label="{{ __('landing.navigation') }}">
        <a class="signpost signpost-go" href="{{ route('student.tests.index') }}">{{ __('training.tests') }}</a>
        <a class="signpost signpost-go" href="{{ route('student.booking.index') }}">{{ __('selfbooking.title') }}</a>
        <a class="signpost" href="{{ route('student.lesson-requests.index') }}">{{ __('booking.title') }}</a>
        <a class="signpost" href="{{ route('student.invoices.index') }}">{{ __('payonline.title') }}</a>
        <a class="signpost" href="{{ route('student.privacy.index') }}">{{ __('privacy.portal.title') }}</a>
        <a class="signpost" href="{{ route('student.announcements') }}">{{ __('operations.messages') }}</a>
        <a class="signpost" href="{{ route('student.assignments.index') }}">{{ __('assignments.title') }}</a>
    </nav>
    <h1>{{ __('landing.portal') }}</h1>
    @if (session('calendar_url'))
        <aside class="portal-reminder">
            <strong>{{ __('booking.calendar.issued') }}</strong>
            <input type="text" readonly value="{{ session('calendar_url') }}" onfocus="this.select()">
        </aside>
    @endif
    @if ($reminder)
        <aside class="portal-reminder">
            <strong>{{ __('booking.reminder') }}</strong>
            <time datetime="{{ $reminder->starts_at->toIso8601String() }}">{{ $reminder->starts_at->format('d.m.Y. H:i') }}</time>
        </aside>
    @endif
    @if ($student)
        <p>{{ $student->full_name }} · {{ $student->email }}</p>
        @php
            $passed = static fn (string $type) => collect($exams)->contains(fn ($e) => $e->exam_type->value === $type && $e->exam_status->value === 'passed');
            $theoryDone = $passed('theory');
            $minutesTotal = collect($packages)->sum('training_minutes');
            $minutesUsed = collect($packages)->sum(fn ($p) => $p->consumed_minutes ?? 0);
            $drivingDone = $minutesTotal > 0 && $minutesUsed >= $minutesTotal;
            $examDone = $passed('practical');
            $stages = [
                [__('landing.steps.enroll.title'), 'done'],
                [__('landing.theory'), $theoryDone ? 'done' : 'current'],
                [__('landing.steps.drive.title'), $drivingDone ? 'done' : ($theoryDone || $minutesUsed > 0 ? 'current' : 'todo')],
                [__('landing.steps.exam.title'), $examDone ? 'done' : ($drivingDone ? 'current' : 'todo')],
            ];
        @endphp
        <section class="feature-card road-card" aria-labelledby="road-heading">
            <h2 id="road-heading">{{ __('landing.road_title') }}</h2>
            <x-road-progress :stages="$stages" />
            <i class="road-flag" aria-hidden="true"></i>
        </section>
        <div class="portal-grid">
            @foreach ($packages as $package)
                <section class="feature-card gauge-card">
                    <h2>{{ __('readiness.training_minutes') }} · {{ $package->category }}</h2>
                    <x-gauge :value="$package->consumed_minutes ?? 0" :max="$package->training_minutes" :label="__('readiness.training_minutes')" unit="min" :caption="(string) max(0, $package->training_minutes - ($package->consumed_minutes ?? 0))" />
                    <p>{{ __('readiness.remaining') }}: {{ $package->training_minutes - ($package->consumed_minutes ?? 0) }} min / {{ $package->training_minutes }} min</p>
                </section>
            @endforeach
            <section class="feature-card">
                <h2>{{ __('landing.driving') }}</h2>
                <ul class="portal-lines">
                @forelse ($lessons as $lesson)
                    <li><time datetime="{{ $lesson->starts_at->toIso8601String() }}">{{ $lesson->starts_at->format('d.m.Y. H:i') }}</time><x-sign :status="$lesson->lesson_status->value">{{ __('portal.status.'.$lesson->lesson_status->value) }}</x-sign></li>
                @empty
                    <li class="portal-empty">{{ __('portal.empty') }}</li>
                @endforelse
                </ul>
            </section>
            <section class="feature-card">
                <h2>{{ __('portal.exams') }}</h2>
                <ul class="portal-lines">
                @forelse ($exams as $exam)
                    <li><span><time datetime="{{ $exam->scheduled_at->toIso8601String() }}">{{ $exam->scheduled_at->format('d.m.Y. H:i') }}</time> · {{ __('portal.exam_type.'.$exam->exam_type->value) }}</span><x-sign :status="$exam->exam_status->value">{{ __('portal.status.'.$exam->exam_status->value) }}</x-sign></li>
                @empty
                    <li class="portal-empty">{{ __('portal.empty') }}</li>
                @endforelse
                </ul>
            </section>
        </div>
        <form method="post" action="{{ route('student.calendar.issue') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('booking.calendar.subscribe') }}</button>
        </form>
    @else
        <p>{{ __('portal.no_student') }}</p>
    @endif
</main>
