<x-layouts.app :title="__('profile.claim_title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('profiles.show', $profile->id) }}">&larr; {{ $profile->name }}</a>
        </header>
        <h1>{{ __('profile.claim_title') }}</h1>
        <p>{{ __('profile.claim_intro', ['name' => $profile->name]) }}</p>
        <form class="claim-form" method="post" action="{{ route('profiles.claim.submit', $profile->id) }}">
            @csrf
            <label>{{ __('profile.contact_name') }}<input name="contact_name" value="{{ old('contact_name') }}" maxlength="120" required></label>
            <label>{{ __('profile.contact_email') }}<input type="email" name="contact_email" value="{{ old('contact_email') }}" maxlength="160" required></label>
            <label>{{ __('profile.contact_phone') }}<input name="contact_phone" value="{{ old('contact_phone') }}" maxlength="40"></label>
            <label>{{ __('profile.proof') }}<textarea name="proof" rows="5" minlength="10" maxlength="2000" required>{{ old('proof') }}</textarea></label>
            <p class="directory-note">{{ __('profile.claim_note') }}</p>
            <div class="hp-field" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
            <button class="button button-accent" type="submit">{{ __('profile.claim_submit') }}</button>
        </form>
    </main>
</x-layouts.app>
