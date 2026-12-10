<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="{{ __('landing.description') }}">
    <title>{{ config('app.name') }} | {{ __('landing.title') }}</title>
    @include('partials.brand-head')
</head>
<body class="public-site">
    <a class="skip-link" href="#main">{{ __('landing.skip') }}</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a>
            <nav class="nav" aria-label="{{ __('landing.navigation') }}">
                <a href="#platforma">{{ __('landing.platform') }}</a>
                <a href="{{ route('student.login-page') }}">{{ __('landing.portal') }}</a>
                <a href="{{ route('schools.directory') }}">{{ __('landing.directory') }}</a>
            </nav>
            <div class="header-tools">
                <details class="language">
                    <summary class="button button-outline" aria-label="{{ __('landing.language') }}: {{ strtoupper(app()->getLocale()) }}">{{ strtoupper(app()->getLocale()) }} <span aria-hidden="true">&#9662;</span></summary>
                    <form method="post" action="{{ route('locale.update') }}">
                        @csrf
                        @foreach (['sr' => 'Srpski', 'bs' => 'Bosanski', 'hr' => 'Hrvatski', 'sl' => 'Slovenščina', 'mk' => 'Македонски', 'en' => 'English'] as $code => $name)
                            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</button>
                        @endforeach
                    </form>
                </details>
                <a class="button button-dark header-action" href="{{ route('filament.practice.auth.login') }}">{{ __('landing.login') }}</a>
            </div>
        </div>
    </header>

    <main id="main">
        <section class="hero" aria-labelledby="hero-title">
            <div class="shell hero-grid">
                <div class="hero-copy">
                    <h1 id="hero-title">{{ __('landing.hero') }}</h1>
                    <p class="hero-description">{{ __('landing.description') }}</p>
                    <div class="signposts">
                        <a class="signpost signpost-go" href="{{ route('student.login-page') }}">{{ __('landing.features.students.link') }}</a>
                        <a class="signpost" href="{{ route('filament.practice.auth.login') }}">{{ __('landing.open_practice') }}</a>
                    </div>
                </div>

                <figure class="board" aria-label="{{ __('landing.preview') }}">
                    <figcaption class="board-head"><strong>{{ __('landing.board_title') }}</strong><span>{{ __('landing.schedule') }} · {{ __('landing.preview') }}</span></figcaption>
                    <div class="board-axis" aria-hidden="true"><span></span><div class="board-scale">@foreach ([8, 10, 12, 14, 16] as $h)<span style="left: {{ round(($h - 8) / 8.5 * 100, 2) }}%">{{ $h }}:00</span>@endforeach</div></div>
                    @foreach ([
                        ['Amar H.', 'A 12-K-345', [[8, 1.5, 'completed', 'landing.driving'], [11, 2, 'scheduled', 'landing.driving'], [14.5, 1.5, 'pending_approval', 'landing.driving']]],
                        ['Selma K.', 'E 41-T-908', [[9, 1, 'completed', 'landing.driving'], [12, 1.5, 'cancelled', 'landing.driving'], [14, 2, 'scheduled', 'landing.driving']]],
                        ['Dario M.', 'J 77-M-120', [[8.5, 2, 'scheduled', 'landing.theory'], [13, 1.5, 'scheduled', 'landing.driving']]],
                    ] as [$name, $plate, $blocks])
                        <div class="board-lane">
                            <div class="board-who"><strong>{{ $name }}</strong><span>{{ $plate }}</span></div>
                            <div class="board-track">
                                @foreach ($blocks as [$from, $len, $status, $label])
                                    <span class="board-block is-{{ $status }}" style="left: {{ round(($from - 8) / 8.5 * 100, 2) }}%; width: {{ round($len / 8.5 * 100, 2) }}%"><x-sign :status="$status">{{ __('portal.status.'.$status) }}</x-sign></span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <ul class="board-legend">
                        @foreach (['scheduled', 'completed', 'pending_approval', 'cancelled'] as $status)
                            <li><x-sign :status="$status">{{ __('portal.status.'.$status) }}</x-sign></li>
                        @endforeach
                    </ul>
                </figure>
            </div>
            <i class="road-line" aria-hidden="true"></i>
        </section>

        <section class="shell road" id="platforma" aria-labelledby="road-title">
            <h2 id="road-title">{{ __('landing.road_title') }}</h2>
            <x-road-progress class="road-demo" :stages="[
                [__('landing.steps.enroll.title'), 'done'],
                [__('landing.theory'), 'done'],
                [__('landing.steps.drive.title'), 'current'],
                [__('landing.steps.exam.title'), 'todo'],
            ]" />
            <ul class="road-notes">
                @foreach (['enroll', 'drive', 'exam'] as $step)
                    <li><h3>{{ __("landing.steps.$step.title") }}</h3><p>{{ __("landing.steps.$step.body") }}</p></li>
                @endforeach
            </ul>
        </section>

        <section class="audiences" aria-label="{{ __('landing.features_heading') }}">
            <div class="shell audience-grid">
                @foreach ([
                    ['for_learners', 'students', route('student.login-page'), 'learners'],
                    ['for_schools', 'practice', route('filament.practice.auth.login'), 'schools'],
                ] as [$audience, $feature, $destination, $kind])
                    <article class="audience-card audience-{{ $kind }}">
                        <h2>{{ __("landing.$audience.title") }}</h2>
                        <p>{{ __("landing.$audience.body") }}</p>
                        <ul class="check-list">
                            @foreach (__("landing.$audience.points") as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                        <a class="signpost {{ $kind === 'learners' ? '' : 'signpost-go' }}" href="{{ $destination }}">{{ __("landing.features.$feature.link") }}</a>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="shell cta" aria-labelledby="cta-title">
            <div class="cta-row">
                <div>
                    <h2 id="cta-title">{{ __('landing.cta_title') }}</h2>
                    <p>{{ __('landing.features.schools.body') }}</p>
                </div>
                <a class="signpost signpost-go" href="{{ route('schools.directory') }}">{{ __('landing.features.schools.link') }}</a>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="shell footer-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a>
            <span class="footer-domain">vozacka.net</span>
            @auth
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
                </form>
            @endauth
            <a href="{{ route('filament.platform.auth.login') }}">{{ __('landing.admin') }}</a>
        </div>
    </footer>
</body>
</html>
