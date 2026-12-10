<x-layouts.app :title="__('privacy.request.title.'.$kind)">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a></header>
        <h1>{{ __('privacy.request.title.'.$kind) }}</h1>
        <p>{{ __('privacy.request.intro.'.$kind) }}</p>
        <form method="post" action="{{ route('privacy.request.submit', $slug) }}" class="learner-login">
            @csrf
            @error('email') <p role="alert">{{ $message }}</p> @enderror
            <label>{{ __('practice.fields.email') }} <input type="email" name="email" required maxlength="254" autocomplete="email"></label>
            <button class="button button-accent" type="submit">{{ __('privacy.request.send') }}</button>
        </form>
        <p><small>{{ __('privacy.legal_note') }}</small></p>
    </main>
</x-layouts.app>
