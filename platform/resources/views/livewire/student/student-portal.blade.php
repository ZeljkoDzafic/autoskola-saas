<div class="shell portal-content">
    <header class="portal-header">
        <a class="brand" href="{{ route('home') }}">Auto<span>Škola</span></a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
        </form>
    </header>
    <a class="button button-accent" href="{{ route('student.tests.index') }}">{{ __('training.tests') }} →</a>
    <a class="button button-outline" href="{{ route('student.lesson-requests.index') }}">{{ __('booking.title') }} →</a>
    <a class="button button-outline" href="{{ route('student.announcements') }}">{{ __('operations.messages') }} →</a>
    <a class="button button-outline" href="{{ route('student.assignments.index') }}">{{ __('assignments.title') }} →</a>
    <h1>{{ __('landing.portal') }}</h1>
    @if (session('calendar_url'))
        <aside class="portal-reminder">
            <strong>{{ __('booking.calendar.issued') }}</strong>
            <input type="text" readonly value="{{ session('calendar_url') }}" onfocus="this.select()" style="width:100%">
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
        <div class="portal-grid">
            @foreach ($packages as $package)
                <section class="feature-card">
                    <h2>{{ __('readiness.training_minutes') }} · {{ $package->category }}</h2>
                    <p>{{ __('readiness.remaining') }}: {{ $package->training_minutes - ($package->consumed_minutes ?? 0) }} min / {{ $package->training_minutes }} min</p>
                </section>
            @endforeach
            <section class="feature-card">
                <h2>{{ __('landing.driving') }}</h2>
                @forelse ($lessons as $lesson)
                    <p><time datetime="{{ $lesson->starts_at->toIso8601String() }}">{{ $lesson->starts_at->format('d.m.Y. H:i') }}</time> · {{ __('portal.status.'.$lesson->lesson_status->value) }}</p>
                @empty
                    <p>{{ __('portal.empty') }}</p>
                @endforelse
            </section>
            <section class="feature-card">
                <h2>{{ __('portal.exams') }}</h2>
                @forelse ($exams as $exam)
                    <p><time datetime="{{ $exam->scheduled_at->toIso8601String() }}">{{ $exam->scheduled_at->format('d.m.Y. H:i') }}</time> · {{ __('portal.exam_type.'.$exam->exam_type->value) }} · {{ __('portal.status.'.$exam->exam_status->value) }}</p>
                @empty
                    <p>{{ __('portal.empty') }}</p>
                @endforelse
            </section>
        </div>
        <form method="post" action="{{ route('student.calendar.issue') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('booking.calendar.subscribe') }}</button>
        </form>
    @else
        <p>{{ __('portal.no_student') }}</p>
    @endif
</div>
