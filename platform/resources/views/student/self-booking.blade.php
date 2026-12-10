<x-layouts.app :title="__('selfbooking.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('selfbooking.title') }}</h1>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        @if ($notified) <p role="status">{{ __('selfbooking.waitlist.notified') }}</p> @endif

        @unless ($settings->self_booking_enabled)
            <p class="portal-empty">{{ __('selfbooking.disabled') }} <a href="{{ route('student.lesson-requests.index') }}">{{ __('booking.title') }}</a></p>
        @else
            <div class="portal-grid">
                <section class="feature-card">
                    <h2>{{ __('selfbooking.free') }}</h2>
                    @if ($reschedule) <p>{{ __('selfbooking.reschedule_hint') }}</p> @endif
                    @if ($enrollments->count() > 1)
                        <form method="get">
                            <select name="enrollment" onchange="this.form.submit()">
                                @foreach ($enrollments as $e) <option value="{{ $e->id }}" @selected($enrollment?->id === $e->id)>{{ $e->category }}</option> @endforeach
                            </select>
                        </form>
                    @endif
                    @forelse ($slots as $slot)
                        <form method="post" action="{{ route('student.booking.store') }}" class="slot-row">
                            @csrf
                            <input type="hidden" name="enrollment_id" value="{{ $enrollment->id }}">
                            <input type="hidden" name="instructor_id" value="{{ $slot->instructorId }}">
                            <input type="hidden" name="starts_at" value="{{ $slot->startsAt->toIso8601String() }}">
                            @if ($reschedule) <input type="hidden" name="reschedule" value="{{ $reschedule->id }}"> @endif
                            <span>{{ $slot->startsAt->setTimezone(config('app.timezone'))->format('d.m.Y. H:i') }} · {{ $slot->instructorName }}</span>
                            <button class="button button-accent" type="submit">{{ __($reschedule ? 'selfbooking.reschedule' : 'selfbooking.book') }}</button>
                        </form>
                    @empty
                        <p class="portal-empty">{{ __('selfbooking.none') }}</p>
                        @if ($settings->waitlist_enabled && $enrollment)
                            <form method="post" action="{{ route('student.booking.waitlist') }}" class="learner-login">
                                @csrf
                                <p>{{ __('selfbooking.waitlist.hint') }}</p>
                                <input type="hidden" name="enrollment_id" value="{{ $enrollment->id }}">
                                <label>{{ __('selfbooking.waitlist.from') }} <input type="datetime-local" name="window_from" required></label>
                                <label>{{ __('selfbooking.waitlist.to') }} <input type="datetime-local" name="window_to" required></label>
                                <button class="button button-outline" type="submit">{{ __('selfbooking.waitlist.join') }}</button>
                            </form>
                        @endif
                    @endforelse
                </section>
                <section class="feature-card">
                    <h2>{{ __('selfbooking.my_lessons') }}</h2>
                    @forelse ($lessons as $lesson)
                        <div class="slot-row">
                            <span>{{ $lesson->starts_at->setTimezone(config('app.timezone'))->format('d.m.Y. H:i') }} · {{ $lesson->instructor?->display_name }}
                                @if ($lesson->lesson_status->value === 'pending_approval') <small>({{ __('selfbooking.pending') }})</small> @endif</span>
                            <a class="button button-outline" href="{{ route('student.booking.index', ['reschedule' => $lesson->id]) }}">{{ __('selfbooking.reschedule') }}</a>
                            <form method="post" action="{{ route('student.booking.cancel', $lesson->id) }}">@csrf<button class="button button-outline" type="submit">{{ __('selfbooking.cancel') }}</button></form>
                        </div>
                    @empty
                        <p class="portal-empty">{{ __('portal.empty') }}</p>
                    @endforelse
                </section>
            </div>
        @endunless

        <section class="feature-card">
            <h2>{{ __('messaging.prefs.title') }}</h2>
            <p>{{ __('messaging.prefs.hint') }}</p>
            @if (session('link_url'))
                <aside class="portal-reminder">
                    <strong>{{ __('messaging.prefs.link_ready', ['channel' => __('messaging.channels.'.session('link_channel'))]) }}</strong>
                    <a class="button button-accent" href="{{ session('link_url') }}" rel="noopener">{{ __('messaging.prefs.link_open') }}</a>
                </aside>
            @endif
            @foreach (['telegram', 'viber'] as $channel)
                <form method="post" action="{{ route('student.booking.channels.link') }}" class="slot-row">
                    @csrf
                    <input type="hidden" name="channel" value="{{ $channel }}">
                    <strong>{{ __('messaging.channels.'.$channel) }}</strong>
                    <button class="button button-outline" type="submit">{{ __('messaging.prefs.link') }}</button>
                </form>
            @endforeach
            @foreach (['telegram', 'viber', 'sms'] as $channel)
                <form method="post" action="{{ route('student.booking.channels') }}" class="slot-row">
                    @csrf
                    <input type="hidden" name="channel" value="{{ $channel }}">
                    <strong>{{ __('messaging.channels.'.$channel) }}</strong>
                    <input type="text" name="address" maxlength="100" placeholder="{{ __('messaging.prefs.address') }}">
                    <button class="button button-accent" name="action" value="in" type="submit">{{ __('messaging.prefs.opt_in') }}</button>
                    <button class="button button-outline" name="action" value="out" type="submit">{{ __('messaging.prefs.opt_out') }}</button>
                </form>
            @endforeach
        </section>
    </main>
</x-layouts.app>
