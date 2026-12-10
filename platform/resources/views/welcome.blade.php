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
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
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
                        @foreach (['sr' => 'Srpski', 'bs' => 'Bosanski', 'hr' => 'Hrvatski', 'sl' => 'Slovenščina', 'mk' => 'Македонски', 'en' => 'English'] as $code => $name)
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
                    <a class="button button-accent button-lg" href="{{ route('filament.practice.auth.login') }}">{{ __('landing.open_practice') }} <span aria-hidden="true">↗</span></a>
                    <a class="button button-outline button-lg" href="{{ route('student.login-page') }}">{{ __('landing.features.students.link') }} <span aria-hidden="true">→</span></a>
                </div>
                <ul class="chips" aria-label="{{ __('landing.platform') }}">
                    @foreach (__('landing.chips') as $chip)
                        <li>{{ $chip }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="hero-visual">
                <img src="{{ asset('images/driving-school.webp') }}" alt="" width="1440" height="960" fetchpriority="high">
                <div class="schedule">
                    <div class="schedule-header">
                        <div><span class="schedule-caption">{{ __('landing.preview') }}</span><strong>{{ __('landing.schedule') }}</strong></div>
                        <x-brand-logo :label="false" class="schedule-logo" />
                    </div>
                    <div class="schedule-row"><time datetime="09:00">09:00</time><span class="schedule-dot"></span><span>{{ __('landing.driving') }} · B</span></div>
                    <div class="schedule-row"><time datetime="11:30">11:30</time><span class="schedule-dot schedule-dot-blue"></span><span>{{ __('landing.theory') }}</span></div>
                </div>
            </div>
        </section>

        <section class="shell directory-teaser" id="imenik" aria-labelledby="teaser-title">
            <h2 id="teaser-title">{{ __('hybrid.directory.title') }}</h2>
            <p>{{ __('hybrid.directory.body') }}</p>
            <form method="get" action="{{ route('schools.directory') }}" role="search">
                <label>{{ __('directory.city') }}
                    <select name="city">
                        <option value="">{{ __('directory.all_cities') }}</option>
                        @foreach ($cities as $city)<option value="{{ $city }}">{{ $city }}</option>@endforeach
                    </select>
                </label>
                <label>{{ __('directory.category') }}
                    <select name="category">
                        <option value="">{{ __('directory.all_categories') }}</option>
                        @foreach ($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach
                    </select>
                </label>
                <button class="button button-accent" type="submit">{{ __('hybrid.directory.search') }}</button>
            </form>
            @if ($topSchools->isEmpty())
                <p class="portal-empty">{{ __('directory.empty') }}</p>
            @else
                <ul class="teaser-cards">
                    @foreach ($topSchools as $school)
                        <li class="feature-card">
                            <h3><a href="{{ route('schools.show', $school->id) }}">{{ $school->public_name }}</a></h3>
                            <p class="directory-meta">{{ $school->city ?? $school->country_code }}@if ($school->categories) · {{ implode(', ', $school->categories) }}@endif</p>
                            <x-rating :value="$school->rating_avg" :count="$school->rating_count" />
                        </li>
                    @endforeach
                </ul>
            @endif
            <p><a class="button button-outline" href="{{ route('schools.directory') }}">{{ __('hybrid.directory.all') }} <span aria-hidden="true">→</span></a></p>
        </section>

        <section class="asphalt" aria-labelledby="asphalt-title">
            <div class="shell asphalt-grid">
                <div>
                    <h2 id="asphalt-title">{{ __('hybrid.asphalt.title') }} <em>{{ __('hybrid.asphalt.accent') }}</em></h2>
                    <p>{{ __('hybrid.asphalt.body') }}</p>
                </div>
                <figure class="board" aria-label="{{ __('landing.preview') }}">
                    <figcaption class="board-head"><strong>{{ __('landing.board_title') }}</strong><span>{{ __('landing.schedule') }} · {{ __('landing.preview') }}</span></figcaption>
                    @foreach ([
                        ['Amar H.', 'A 12-K-345', [[8, 1.5, 'completed'], [11, 2, 'scheduled'], [14.5, 1.5, 'pending_approval']]],
                        ['Selma K.', 'E 41-T-908', [[9, 1, 'completed'], [12, 1.5, 'cancelled'], [14, 2, 'scheduled']]],
                    ] as [$name, $plate, $blocks])
                        <div class="board-lane">
                            <div class="board-who"><strong>{{ $name }}</strong><span>{{ $plate }}</span></div>
                            <div class="board-track">
                                @foreach ($blocks as [$from, $len, $status])
                                    <span class="board-block is-{{ $status }}" style="left: {{ round(($from - 8) / 8.5 * 100, 2) }}%; width: {{ round($len / 8.5 * 100, 2) }}%"><x-sign :status="$status">{{ __('portal.status.'.$status) }}</x-sign></span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </figure>
            </div>
            <i class="road-line" aria-hidden="true"></i>
        </section>

        <section class="shell road" aria-labelledby="road-title">
            <h2 id="road-title">{{ __('landing.road_title') }}</h2>
            <x-road-progress class="road-demo" :stages="[
                [__('landing.steps.enroll.title'), 'done'],
                [__('landing.theory'), 'done'],
                [__('landing.steps.drive.title'), 'current'],
                [__('landing.steps.exam.title'), 'todo'],
            ]" />
        </section>

        <section class="audiences" id="platforma" aria-labelledby="audiences-title">
            <div class="shell">
                <div class="section-intro">
                    <p class="eyebrow"><span aria-hidden="true"></span>{{ __('landing.platform') }}</p>
                    <h2 id="audiences-title">{{ __('landing.features_heading') }}</h2>
                </div>
                <div class="audience-grid">
                    @foreach ([
                        ['for_schools', 'practice', route('filament.practice.auth.login')],
                        ['for_learners', 'students', route('student.login-page')],
                    ] as [$audience, $feature, $destination])
                        <article class="audience-card">
                            <h3>{{ __("landing.$audience.title") }}</h3>
                            <p>{{ __("landing.$audience.body") }}</p>
                            <ul class="check-list">
                                @foreach (__("landing.$audience.points") as $point)
                                    <li>{{ $point }}</li>
                                @endforeach
                            </ul>
                            <a class="button button-outline" href="{{ $destination }}">{{ __("landing.features.$feature.link") }} <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="shell road" aria-labelledby="road-title">
            <p class="eyebrow"><span aria-hidden="true"></span>{{ __('landing.steps_eyebrow') }}</p>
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

        <section class="board-section" aria-labelledby="board-title">
            <div class="shell board-layout">
                <div class="board-copy">
                    <p class="eyebrow"><span aria-hidden="true"></span>{{ __('landing.for_schools.title') }}</p>
                    <h2 id="board-title">{{ __('landing.board_title') }}</h2>
                    <p>{{ __('landing.board_body') }}</p>
                </div>
                <figure class="board" aria-label="{{ __('landing.preview') }}">
                    <figcaption class="board-head"><strong>{{ __('landing.schedule') }}</strong><span>{{ __('landing.preview') }}</span></figcaption>
                    <div class="board-axis" aria-hidden="true"><span></span><div class="board-scale">@foreach ([8, 10, 12, 14, 16] as $h)<span style="left: {{ round(($h - 8) / 8.5 * 100, 2) }}%">{{ $h }}:00</span>@endforeach</div></div>
                    @foreach ([
                        ['Amar H.', 'A 12-K-345', [[8, 1.5, 'completed'], [11, 2, 'scheduled'], [14.5, 1.5, 'pending_approval']]],
                        ['Selma K.', 'E 41-T-908', [[9, 1, 'completed'], [12, 1.5, 'cancelled'], [14, 2, 'scheduled']]],
                        ['Dario M.', 'J 77-M-120', [[8.5, 2, 'scheduled'], [13, 1.5, 'scheduled']]],
                    ] as [$name, $plate, $blocks])
                        <div class="board-lane">
                            <div class="board-who"><strong>{{ $name }}</strong><span>{{ $plate }}</span></div>
                            <div class="board-track">
                                @foreach ($blocks as [$from, $len, $status])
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
        </section>

        <section class="shell cta" aria-labelledby="cta-title">
            <div class="cta-card">
                <div>
                    <h2 id="cta-title">{{ __('landing.cta_title') }}</h2>
                    <p>{{ __('landing.features.schools.body') }}</p>
                </div>
                <a class="button button-accent button-lg" href="{{ route('schools.directory') }}">{{ __('landing.features.schools.link') }} <span aria-hidden="true">→</span></a>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="shell footer-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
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
