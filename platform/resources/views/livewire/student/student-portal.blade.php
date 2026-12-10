<main class="shell portal-content" id="main">
    <header class="portal-header">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
        </form>
    </header>
    <nav class="portal-nav" aria-label="{{ __('landing.navigation') }}">
        <a class="button button-accent" href="{{ route('student.tests.index') }}">{{ __('training.tests') }} <span aria-hidden="true">→</span></a>
        <a class="button button-accent" href="{{ route('student.booking.index') }}">{{ __('selfbooking.title') }} <span aria-hidden="true">→</span></a>
        <a class="button button-outline" href="{{ route('student.lesson-requests.index') }}">{{ __('booking.title') }} <span aria-hidden="true">→</span></a>
        <a class="button button-outline" href="{{ route('student.invoices.index') }}">{{ __('payonline.title') }} <span aria-hidden="true">→</span></a>
        <a class="button button-outline" href="{{ route('student.privacy.index') }}">{{ __('privacy.portal.title') }} <span aria-hidden="true">→</span></a>
        <a class="button button-outline" href="{{ route('student.announcements') }}">{{ __('operations.messages') }} <span aria-hidden="true">→</span></a>
        <a class="button button-outline" href="{{ route('student.assignments.index') }}">{{ __('assignments.title') }} <span aria-hidden="true">→</span></a>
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
        <div class="portal-grid">
            @foreach ($packages as $package)
                <section class="feature-card">
                    <h2>{{ __('readiness.training_minutes') }} · {{ $package->category }}</h2>
                    <p>{{ __('readiness.remaining') }}: {{ $package->training_minutes - ($package->consumed_minutes ?? 0) }} min / {{ $package->training_minutes }} min</p>
                    @php($usedShare = $package->training_minutes > 0 ? min(100, max(0, (int) round((($package->consumed_minutes ?? 0) / $package->training_minutes) * 100))) : 0)
                    <div class="progress" role="progressbar" aria-label="{{ __('readiness.training_minutes') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $usedShare }}"><span style="width: {{ $usedShare }}%"></span></div>
                </section>
            @endforeach
            <section class="feature-card">
                <h2>{{ __('landing.driving') }}</h2>
                @forelse ($lessons as $lesson)
                    <p><time datetime="{{ $lesson->starts_at->toIso8601String() }}">{{ $lesson->starts_at->format('d.m.Y. H:i') }}</time> · {{ __('portal.status.'.$lesson->lesson_status->value) }}</p>
                @empty
                    <p class="portal-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </section>
            <section class="feature-card">
                <h2>{{ __('portal.exams') }}</h2>
                @forelse ($exams as $exam)
                    <p><time datetime="{{ $exam->scheduled_at->toIso8601String() }}">{{ $exam->scheduled_at->format('d.m.Y. H:i') }}</time> · {{ __('portal.exam_type.'.$exam->exam_type->value) }} · {{ __('portal.status.'.$exam->exam_status->value) }}</p>
                @empty
                    <p class="portal-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </section>
        </div>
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
