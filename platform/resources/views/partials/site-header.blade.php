{{-- Header of the public information pages (/kako-radi, /kontakt): brand, main links, language picker (same POST /jezik as the landing). --}}
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        <nav class="nav" aria-label="{{ __('landing.navigation') }}">
            <a href="{{ route('how-it-works') }}" @if (request()->routeIs('how-it-works')) aria-current="page" @endif>{{ __('landing.how') }}</a>
            <a href="{{ route('home') }}#platforma">{{ __('landing.platform') }}</a>
            <a href="{{ route('student.login-page') }}">{{ __('landing.portal') }}</a>
            <a href="{{ route('schools.directory') }}">{{ __('landing.directory') }}</a>
            <a href="{{ route('demo.intro') }}">{{ __('training.demo.nav') }}</a>
            <a href="{{ route('pricing') }}" @if (request()->routeIs('pricing')) aria-current="page" @endif>{{ __('pricing.nav') }}</a>
        </nav>
        <div class="header-tools">
            <details class="language">
                <summary class="button button-outline" aria-label="{{ __('landing.language') }}: {{ strtoupper(app()->getLocale()) }}">{{ strtoupper(app()->getLocale()) }} <span aria-hidden="true">⌄</span></summary>
                <form method="post" action="{{ route('locale.update') }}">
                    @csrf
                    @foreach (['sr' => 'Srpski', 'bs' => 'Bosanski', 'hr' => 'Hrvatski', 'sl' => 'Slovenščina', 'mk' => 'Македонски', 'en' => 'English'] as $code => $name)
                        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</button>
                    @endforeach
                </form>
            </details>
            <a class="button button-dark header-action" href="{{ route('filament.practice.auth.login') }}">{{ __('landing.login') }} <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</header>
