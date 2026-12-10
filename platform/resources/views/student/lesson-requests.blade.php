<x-layouts.app :title="__('booking.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('booking.title') }}</h1>
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        <div class="portal-grid">
            @if ($enrollments->isNotEmpty())
                <form method="post" action="{{ route('student.lesson-requests.store') }}" class="feature-card learner-login booking-form">
                    @csrf
                    <label for="enrollment_id">{{ __('practice.fields.enrollment_id') }}</label>
                    <select name="enrollment_id" id="enrollment_id" required>
                        @foreach ($enrollments as $enrollment)
                            <option value="{{ $enrollment->id }}" @selected(old('enrollment_id') === $enrollment->id)>
                                {{ $enrollment->category }} · {{ $enrollment->enrolled_on->format('d.m.Y.') }}
                            </option>
                        @endforeach
                    </select>
                    <label for="starts_at">{{ __('practice.fields.starts_at') }}</label>
                    <input type="datetime-local" name="starts_at" id="starts_at" value="{{ old('starts_at') }}" required>
                    <label for="ends_at">{{ __('practice.fields.ends_at') }}</label>
                    <input type="datetime-local" name="ends_at" id="ends_at" value="{{ old('ends_at') }}" required>
                    <button class="button button-accent" type="submit">{{ __('booking.request') }}</button>
                </form>
            @endif
            <section class="feature-card">
                <h2>{{ __('booking.history') }}</h2>
                @forelse ($requests as $request)
                    <p class="slot-row"><time datetime="{{ $request->starts_at->toIso8601String() }}">{{ $request->starts_at->format('d.m.Y. H:i') }}</time><x-sign :status="$request->status">{{ __('booking.status.'.$request->status) }}</x-sign></p>
                @empty
                    <p class="portal-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </section>
        </div>
    </main>
</x-layouts.app>
