<x-layouts.app :title="__('onboarding.invite')">
    <main class="shell portal-content" id="main">
        <h1>{{ $organization->public_name }}</h1>
        <p>{{ __('onboarding.invite') }} · {{ $record->email }}</p>
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

        @if (($exists && auth()->check() && strcasecmp((string) auth()->user()?->email, $record->email) !== 0) || (! $exists && auth()->check()))
            <p>{{ __('onboarding.other_account') }}</p>
        @else
            <form method="post" action="{{ route('school.invite.accept', compact('school', 'invite')) }}" class="feature-card learner-login">
                @csrf
                <input type="hidden" name="key" value="{{ $key }}">
                @guest
                    <label for="password">{{ __('portal.password') }}</label>
                    <input id="password" type="password" name="password" autocomplete="{{ $exists ? 'current-password' : 'new-password' }}" maxlength="72" required>
                    @unless ($exists)
                    <label for="password-confirmation">{{ __('onboarding.repeat_password') }}</label>
                    <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required>
                    @endunless
                @endguest
                <label class="check"><input type="checkbox" name="accept_legal" value="1" required> <span>{!! \App\Support\Legal\LegalPages::acceptHtml() !!}</span></label>
                <p class="directory-note">{{ __('legal.register_version', ['version' => config('legal.version')]) }}</p>
                <button type="submit" class="button button-accent">{{ __('onboarding.accept') }}</button>
            </form>
        @endif
    </main>
</x-layouts.app>
