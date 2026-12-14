<x-layouts.app :title="__('training.demo.finished_title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        </header>
        <h1>{{ __('training.demo.finished_title') }}</h1>
        <p class="demo-banner" role="note"><strong>{{ __('training.demo.badge') }}</strong> {{ __('training.demo.finished_lead') }}</p>
        @if (session('verified')) <p role="status">{{ __('training.demo.verify.done') }}</p> @endif
        <div class="demo-gate">
            <section class="feature-card">
                <h2>{{ __('training.demo.register_title') }}</h2>
                <form class="demo-form" method="post" action="{{ route('demo.register') }}">
                    @csrf
                    <label>{{ __('training.demo.email') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
                    <label>{{ __('training.demo.password') }}<input type="password" name="password" autocomplete="new-password" minlength="10" required></label>
                    <label class="check"><input type="checkbox" name="accept_legal" value="1" required @checked(old('accept_legal'))> <span>{!! \App\Support\Legal\LegalPages::acceptHtml() !!}</span></label>
                    <p class="directory-note">{{ __('legal.register_version', ['version' => config('legal.version')]) }}</p>
                    @error('accept_legal') <p role="alert">{{ $message }}</p> @enderror
                    <label class="check"><input type="checkbox" name="marketing" value="1"> <span>{{ __('training.demo.marketing') }}</span></label>
                    <p class="directory-note">{{ __('training.demo.marketing_note') }}</p>
                    <p class="directory-note">{{ __('training.demo.data_note') }}</p>
                    <div class="hp-field" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    @error('email') <p role="alert">{{ $message }}</p> @enderror
                    @error('password') <p role="alert">{{ $message }}</p> @enderror
                    <button class="button button-accent" type="submit">{{ __('training.demo.register') }}</button>
                </form>
            </section>
            <section class="feature-card">
                <h2>{{ __('training.demo.login_title') }}</h2>
                <form class="demo-form" method="post" action="{{ route('demo.login') }}">
                    @csrf
                    <label>{{ __('training.demo.email') }}<input type="email" name="email" autocomplete="email" required></label>
                    <label>{{ __('training.demo.password') }}<input type="password" name="password" autocomplete="current-password" required></label>
                    <button class="button button-outline" type="submit">{{ __('training.demo.login') }}</button>
                </form>
            </section>
        </div>
    </main>
</x-layouts.app>
