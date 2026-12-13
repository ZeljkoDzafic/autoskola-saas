@php
    $seoCity = $seoCity ?? null;
    $heading = $seoCity !== null ? __('directory.city_title', ['city' => $seoCity]) : __('landing.directory');
    $desc = $seoCity !== null ? __('directory.city_description', ['city' => $seoCity, 'count' => $schools->count() + $unclaimed->count()]) : __('landing.features.schools.body');
    $hasFilters = $filters['city'] !== '' || $filters['category'] !== '' || $filters['sort'] !== 'rating' || $filters['q'] !== '' || $filters['max_price'] !== '';
@endphp
<x-layouts.app :title="$heading" :description="$desc" :ogTitle="$heading" :ogDescription="$desc">
    <main class="shell portal-content directory" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('student.login-page') }}">{{ __('landing.features.students.link') }}</a>
        </header>
        <h1>{{ $heading }}</h1>
        <p class="directory-lead">{{ $desc }}</p>
        @if (session('status') === 'removal')<p role="status" class="demo-banner">{{ __('profile.removal_done') }}</p>@endif
        @if (session('status') === 'correction')<p role="status" class="demo-banner">{{ __('profile.correction_done') }}</p>@endif

        <form class="directory-filters" method="get" action="{{ route('schools.directory') }}" role="search">
            <label>{{ __('directory.search') }}
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="80" autocomplete="off">
            </label>
            <label>{{ __('directory.city') }}
                <select name="city">
                    <option value="">{{ __('directory.all_cities') }}</option>
                    @foreach ($cities as $city)<option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>@endforeach
                </select>
            </label>
            <label>{{ __('directory.category') }}
                <select name="category">
                    <option value="">{{ __('directory.all_categories') }}</option>
                    @foreach ($categories as $category)<option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>@endforeach
                </select>
            </label>
            <label>{{ __('directory.max_price') }}
                <input type="number" name="max_price" value="{{ $filters['max_price'] }}" min="0" max="100000" step="1" inputmode="numeric">
            </label>
            <label>{{ __('directory.sort') }}
                <select name="sort">
                    @foreach (__('directory.sorts') as $value => $label)<option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <input type="hidden" name="near_lat" value="{{ $near[0] ?? '' }}" data-near-lat>
            <input type="hidden" name="near_lng" value="{{ $near[1] ?? '' }}" data-near-lng>
            <button class="button button-outline" type="button" data-near-me hidden>{{ __('directory.near_me') }}</button>
            <button class="button button-accent" type="submit">{{ __('directory.filter') }}</button>
            @if ($hasFilters)
                <a class="button button-outline" href="{{ route('schools.directory') }}">{{ __('directory.reset') }}</a>
            @endif
        </form>

        <p class="directory-count" role="status">{{ __('directory.found', ['count' => $schools->count()]) }}</p>

        @if ($schools->isEmpty() && $unclaimed->isEmpty())
            <p class="portal-empty">{{ __('directory.empty') }}</p>
        @endif
        @if ($schools->isNotEmpty())
            <script type="application/ld+json">{!! json_encode([
                '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $heading,
                'itemListElement' => $schools->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $s->public_name, 'url' => route('schools.show', $s->id)])->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
            <ol class="directory-list">
                @foreach ($schools as $school)
                    <li class="feature-card directory-item">
                        <span class="directory-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="directory-main">
                            <h2><a href="{{ route('schools.show', $school->id) }}">{{ $school->public_name }}</a>@if ($school->verified) <span class="badge-verified">✓ {{ __('hybrid.verified') }}</span>@endif</h2>
                            <p class="directory-meta">{{ $school->city ?? $school->country_code }}@if ($school->categories) · {{ __('directory.categories') }}: {{ implode(', ', $school->categories) }}@endif</p>
                            @if ($school->distance_km !== null)
                                <p class="directory-distance">{{ __('directory.distance_km', ['km' => number_format($school->distance_km, 1, ',', '.')]) }}</p>
                            @endif
                            @if ($school->latitude !== null && $school->longitude !== null)
                                <p><a href="https://www.openstreetmap.org/?mlat={{ $school->latitude }}&amp;mlon={{ $school->longitude }}#map=16/{{ $school->latitude }}/{{ $school->longitude }}" rel="noopener noreferrer" target="_blank">{{ __('directory.open_map') }}</a></p>
                            @endif
                            @if ($school->price_from !== null)
                                <p class="price-from">{{ __('directory.price_from', ['price' => number_format($school->price_from, 2, ',', '.').' '.$school->price_currency]) }}</p>
                            @endif
                        </div>
                        <div class="directory-stats">
                            <x-rating :value="$school->rating_avg" :count="$school->rating_count" />
                            <p class="directory-pass">
                                @if ($school->pass_rate !== null)
                                    <strong>{{ rtrim(rtrim(number_format($school->pass_rate, 1, ',', ''), '0'), ',') }} %</strong>
                                    <span>{{ __('directory.pass_rate') }} · {{ __('directory.pass_hint', ['count' => $school->exams_total]) }}</span>
                                @else
                                    <span>{{ __('directory.few_exams') }}</span>
                                @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($unclaimed->isNotEmpty())
            <section aria-labelledby="unclaimed-title">
                <h2 id="unclaimed-title">{{ __('profile.section_title') }}</h2>
                <p class="directory-note">{{ __('profile.section_note') }}</p>
                <ul class="unclaimed-list">
                    @foreach ($unclaimed as $profile)
                        <li class="feature-card">
                            <h3><a href="{{ route('profiles.show', $profile->id) }}">{{ $profile->name }}</a></h3>
                            <p class="directory-meta"><span class="unclaimed-badge">{{ __('profile.badge') }}</span> {{ $profile->city }}@if ($profile->categories) · {{ __('directory.categories') }}: {{ implode(', ', $profile->categories) }}@endif</p>
                            <p class="unclaimed-links"><a href="{{ route('profiles.claim', $profile->id) }}">{{ __('profile.claim_link') }}</a></p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <p class="directory-note">{{ __('directory.rank_note') }}</p>
        <p class="directory-note"><a href="{{ route('reports.form') }}">{{ __('profile.report_link') }}</a></p>
    </main>
    <script>
        // "Blizu mene": koordinate iz preglednika (samo na klik) idu u upit za racunanje udaljenosti; ne cuvaju se.
        (function () {
            var button = document.querySelector('[data-near-me]');
            if (!button || !navigator.geolocation) { return; }
            button.hidden = false;
            button.addEventListener('click', function () {
                navigator.geolocation.getCurrentPosition(function (pos) {
                    var form = button.form;
                    form.querySelector('[data-near-lat]').value = pos.coords.latitude.toFixed(3);
                    form.querySelector('[data-near-lng]').value = pos.coords.longitude.toFixed(3);
                    var sort = form.querySelector('select[name=sort]');
                    if (sort) { sort.value = 'distance'; }
                    form.submit();
                });
            });
        })();
    </script>
</x-layouts.app>
