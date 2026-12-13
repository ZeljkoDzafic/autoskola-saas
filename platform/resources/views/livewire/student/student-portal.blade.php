<main class="shell portal-content" id="main">
    <header class="portal-header">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
        </form>
    </header>
    <nav class="portal-nav" aria-label="{{ __('landing.navigation') }}">
        <a class="signpost signpost-go" href="{{ route('student.learning.index') }}">{{ __('learning.portal.title') }}</a>
        <a class="signpost signpost-go" href="{{ route('student.tests.index') }}">{{ __('training.tests') }}</a>
        <a class="signpost signpost-go" href="{{ route('student.booking.index') }}">{{ __('selfbooking.title') }}</a>
        <a class="signpost signpost-go" href="{{ route('student.simulator.index') }}">{{ __('simulator.portal.title') }}</a>
        <a class="signpost" href="{{ route('student.lesson-requests.index') }}">{{ __('booking.title') }}</a>
        <a class="signpost" href="{{ route('student.invoices.index') }}">{{ __('payonline.title') }}</a>
        <a class="signpost" href="{{ route('student.skills') }}">{{ __('wave4.skills.title') }}</a>
        <a class="signpost" href="{{ route('student.leaderboard') }}">{{ __('wave4.leaderboard.title') }}</a>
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
        <i class="road-line divider" aria-hidden="true"></i>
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
                @forelse ($lessons as $lesson)
                    <p><time datetime="{{ $lesson->starts_at->toIso8601String() }}">{{ $lesson->starts_at->format('d.m.Y. H:i') }}</time> <x-sign :status="$lesson->lesson_status->value">{{ __('portal.status.'.$lesson->lesson_status->value) }}</x-sign></p>
                @empty
                    <p class="portal-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </section>
            <section class="feature-card">
                <h2>{{ __('portal.exams') }}</h2>
                @forelse ($exams as $exam)
                    <p><time datetime="{{ $exam->scheduled_at->toIso8601String() }}">{{ $exam->scheduled_at->format('d.m.Y. H:i') }}</time> · {{ __('portal.exam_type.'.$exam->exam_type->value) }} <x-sign :status="$exam->exam_status->value">{{ __('portal.status.'.$exam->exam_status->value) }}</x-sign></p>
                @empty
                    <p class="portal-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </section>
        </div>
        @if (count($deadlines) > 0)
            <section class="feature-card" aria-labelledby="deadlines-heading">
                <h2 id="deadlines-heading">{{ __('smart.deadline.portal_title') }}</h2>
                <ul class="portal-lines">
                    @foreach ($deadlines as $deadline)
                        @php($state = \App\Domain\Deadlines\DeadlineService::status($deadline))
                        <li><span>{{ $deadline->due_on->format('d.m.Y.') }} · {{ $deadline->label ?: __('smart.deadline.kind.'.$deadline->kind) }}</span><x-sign :tone="['expired' => 'stop', 'soon' => 'warn', 'done' => 'ok', 'ok' => 'info'][$state]">{{ __('smart.deadline.status.'.$state) }}</x-sign></li>
                    @endforeach
                </ul>
            </section>
        @endif
        @foreach ($requirements as $requirement)
            <section class="feature-card" aria-labelledby="req-heading-{{ $loop->index }}">
                <h2 id="req-heading-{{ $loop->index }}">{{ __('smart.requirements.portal_title') }} · {{ $requirement['category'] }}</h2>
                <ul class="portal-lines">
                    @foreach ($requirement['conditions'] as $c)
                        <li><span>{{ __('smart.requirements.cond.'.$c['key']) }}@if ($c['key'] !== 'signoff'): {{ $c['current'] }} / {{ $c['required'] }}@endif</span><x-sign :tone="$c['met'] ? 'ok' : 'warn'">{{ $c['met'] ? __('smart.board.met') : __('smart.board.not_met') }}</x-sign></li>
                    @endforeach
                </ul>
                <p class="directory-note">{{ __('smart.requirements.disclaimer') }}</p>
            </section>
        @endforeach
        <section class="feature-card school-review" aria-labelledby="review-heading">
            <h2 id="review-heading">{{ __('directory.review.title') }}</h2>
            @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
            @if ($canReview)
                <p>{{ __('directory.review.intro') }}</p>
                @if ($review)<p><strong>{{ __('directory.review.yours', ['rating' => $review->rating]) }}</strong></p>@endif
                <form method="post" action="{{ route('student.review.store') }}" class="learner-login">
                    @csrf
                    <fieldset class="rating-input">
                        <legend>{{ __('directory.review.rating') }}</legend>
                        @foreach (range(1, 5) as $i)
                            <label><input type="radio" name="rating" value="{{ $i }}" required @checked((int) old('rating', $review->rating ?? 0) === $i)> {{ $i }} ★</label>
                        @endforeach
                    </fieldset>
                    @error('rating') <p role="alert">{{ $message }}</p> @enderror
                    <label for="review-body">{{ __('directory.review.body') }}</label>
                    <textarea id="review-body" name="body" rows="3" maxlength="1000">{{ old('body', $review->body ?? '') }}</textarea>
                    @error('body') <p role="alert">{{ $message }}</p> @enderror
                    <button class="button button-accent" type="submit">{{ __('directory.review.submit') }}</button>
                </form>
            @else
                <p class="portal-empty">{{ __('directory.review.not_eligible') }}</p>
            @endif
        </section>
        <form method="post" action="{{ route('student.calendar.issue') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('booking.calendar.subscribe') }}</button>
        </form>
    @else
        <p>{{ __('portal.no_student') }}</p>
    @endif
</main>
