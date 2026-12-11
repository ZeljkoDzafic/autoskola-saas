<x-layouts.app :title="__('profile.change_title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('profiles.show', $profile->id) }}">&larr; {{ $profile->name }}</a>
        </header>
        <h1>{{ __('profile.change_title') }}</h1>
        <p>{{ __('profile.change_intro', ['name' => $profile->name]) }}</p>
        <form class="claim-form" method="post" action="{{ route('profiles.change.submit', $profile->id) }}">
            @csrf
            <label>{{ __('profile.kind') }}
                <select name="kind" required>
                    <option value="removal">{{ __('profile.kind_removal') }}</option>
                    <option value="correction">{{ __('profile.kind_correction') }}</option>
                </select>
            </label>
            <label>{{ __('profile.message') }}<textarea name="message" rows="4" maxlength="2000">{{ old('message') }}</textarea></label>
            <label>{{ __('profile.contact_email_optional') }}<input type="email" name="contact_email" value="{{ old('contact_email') }}" maxlength="160"></label>
            <div class="hp-field" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
            <button class="button button-accent" type="submit">{{ __('profile.change_submit') }}</button>
        </form>
    </main>
</x-layouts.app>
