<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('landing.description') }}">
    <title>{{ __('landing.title') }} | AutoŠkola</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>
    <a class="skip-link" href="#main">{{ __('landing.skip') }}</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"></span>Auto<span>Škola</span></a>
            <nav class="nav" aria-label="{{ __('landing.navigation') }}">
                <a href="#platforma">{{ __('landing.platform') }}</a>
                <a href="{{ route('student.login-page') }}">{{ __('landing.portal') }}</a>
                <a href="{{ route('schools.directory') }}">{{ __('landing.directory') }}</a>
            </nav>
            <div class="header-tools">
                <details class="language">
                    <summary class="button button-outline" aria-label="{{ __('landing.language') }}: {{ strtoupper(app()->getLocale()) }}">{{ strtoupper(app()->getLocale()) }} <span aria-hidden="true">⌄</span></summary>
                    <form method="post" action="{{ route('locale.update') }}">
                        @csrf
                        @foreach (['bs' => 'Bosanski', 'sr' => 'Srpski', 'hr' => 'Hrvatski', 'sl' => 'Slovenščina', 'mk' => 'Македонски', 'en' => 'English'] as $code => $name)
                            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</button>
                        @endforeach
                    </form>
                </details>
                <a class="button button-dark header-action" href="{{ route('filament.practice.auth.login') }}">{{ __('landing.login') }} <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </header>

    <main id="main">
        <section class="shell hero" aria-labelledby="hero-title">
            <div class="hero-copy">
                <p class="eyebrow"><span aria-hidden="true"></span>{{ __('landing.eyebrow') }}</p>
                <h1 id="hero-title">{{ __('landing.hero') }} <em>{{ __('landing.hero_accent') }}</em></h1>
                <p class="hero-description">{{ __('landing.description') }}</p>
                <div class="actions">
                    <a class="button button-accent" href="{{ route('filament.practice.auth.login') }}">{{ __('landing.open_practice') }} <span aria-hidden="true">↗</span></a>
                    <a class="button button-outline" href="#platforma">{{ __('landing.explore') }} <span aria-hidden="true">↓</span></a>
                </div>
            </div>

            <div class="hero-visual">
                <img src="{{ asset('images/driving-school.webp') }}" alt="" width="1440" height="960" fetchpriority="high">
                <div class="visual-label"><span aria-hidden="true"></span>Practice OS</div>
                <div class="schedule">
                    <div class="schedule-header">
                        <div><span class="schedule-caption">{{ __('landing.preview') }}</span><strong>{{ __('landing.schedule') }}</strong></div>
                        <span class="schedule-icon" aria-hidden="true">▦</span>
                    </div>
                    <div class="schedule-row"><time datetime="09:00">09:00</time><span class="schedule-dot"></span><span>{{ __('landing.driving') }} · B</span></div>
                    <div class="schedule-row"><time datetime="11:30">11:30</time><span class="schedule-dot schedule-dot-blue"></span><span>{{ __('landing.theory') }}</span></div>
                </div>
            </div>
        </section>

        <section class="features" id="platforma" aria-labelledby="features-title">
            <div class="shell">
                <div class="section-intro">
                    <p class="eyebrow"><span aria-hidden="true"></span>{{ __('landing.platform') }}</p>
                    <h2 id="features-title">{{ __('landing.features_heading') }}</h2>
                </div>
                <div class="feature-grid">
                    @foreach ([
                        ['practice', '↗', route('filament.practice.auth.login')],
                        ['students', '→', route('student.login-page')],
                        ['schools', '⌕', route('schools.directory')],
                    ] as [$feature, $symbol, $destination])
                        <article class="feature-card">
                            <span class="feature-icon" aria-hidden="true">{{ $symbol }}</span>
                            <h3>{{ __("landing.features.$feature.title") }}</h3>
                            <p>{{ __("landing.features.$feature.body") }}</p>
                            <a href="{{ $destination }}">{{ __("landing.features.$feature.link") }} <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="shell footer-inner">
             <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"></span>Auto<span>Škola</span></a>
             @auth
                 <form method="post" action="{{ route('logout') }}">
                     @csrf
                     <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
                 </form>
             @endauth
             <a href="{{ route('filament.platform.auth.login') }}">{{ __('landing.admin') }} <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
