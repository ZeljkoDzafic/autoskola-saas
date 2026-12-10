<x-layouts.app :title="__('privacy.portal.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('privacy.portal.title') }}</h1>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        <div class="portal-grid">
            <section class="feature-card">
                <h2>{{ __('privacy.portal.consent_title') }}</h2>
                <p>{{ __('privacy.consent.exam_messages.text') }}</p>
                <p><small>{{ __('privacy.portal.notice_version', ['version' => $version]) }}</small></p>
                <p><x-sign :status="$consent ? 'active' : 'neutral'">{{ $consent ? __('privacy.portal.consent_on', ['date' => $consent->granted_at->format('d.m.Y.')]) : __('privacy.portal.consent_off') }}</x-sign></p>
                <form method="post" action="{{ route('student.privacy.consent') }}">
                    @csrf
                    <button class="button button-accent" name="action" value="{{ $consent ? 'revoke' : 'grant' }}" type="submit">{{ $consent ? __('privacy.portal.revoke') : __('privacy.portal.grant') }}</button>
                </form>
            </section>
            <section class="feature-card">
                <h2>{{ __('privacy.portal.export_title') }}</h2>
                <p>{{ __('privacy.portal.export_body') }}</p>
                <form method="post" action="{{ route('student.privacy.export') }}">@csrf<button class="button button-outline" type="submit">{{ __('privacy.portal.export') }}</button></form>
            </section>
            <section class="feature-card">
                <h2>{{ __('privacy.portal.erase_title') }}</h2>
                @if ($pending)
                    <p role="status"><x-sign tone="warn">{{ __('privacy.portal.pending', ['date' => \Illuminate\Support\Carbon::parse($pending->scheduled_for)->format('d.m.Y.')]) }}</x-sign></p>
                    <form method="post" action="{{ route('student.privacy.cancel') }}">@csrf<button class="button button-accent" type="submit">{{ __('privacy.portal.cancel') }}</button></form>
                @else
                    <p>{{ __('privacy.portal.erase_body', ['days' => $days]) }}</p>
                    <form method="post" action="{{ route('student.privacy.erase') }}" class="learner-login">
                        @csrf
                        <label>{{ __('privacy.portal.password') }} <input type="password" name="password" required autocomplete="current-password"></label>
                        <label>{{ __('privacy.portal.phrase') }} <input type="text" name="phrase" required autocomplete="off" placeholder="OBRISI"></label>
                        <button class="button button-outline" type="submit">{{ __('privacy.portal.erase') }}</button>
                    </form>
                @endif
                <p><small>{{ __('privacy.legal_note') }}</small></p>
            </section>
        </div>
    </main>
</x-layouts.app>
