<x-layouts.app :title="__('landing.directory')">
    <main class="shell portal-content directory" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('student.login-page') }}">{{ __('landing.features.students.link') }}</a>
        </header>
        <h1>{{ __('landing.directory') }}</h1>
        <p class="directory-lead">{{ __('landing.features.schools.body') }}</p>

        <form class="directory-filters" method="get" action="{{ route('schools.directory') }}" role="search">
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
            <label>{{ __('directory.sort') }}
                <select name="sort">
                    @foreach (__('directory.sorts') as $value => $label)<option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <button class="button button-accent" type="submit">{{ __('directory.filter') }}</button>
            @if ($filters['city'] !== '' || $filters['category'] !== '' || $filters['sort'] !== 'rating')
                <a class="button button-outline" href="{{ route('schools.directory') }}">{{ __('directory.reset') }}</a>
            @endif
        </form>

        <p class="directory-count" role="status">{{ __('directory.found', ['count' => $schools->count()]) }}</p>

        @if ($schools->isEmpty())
            <p class="portal-empty">{{ __('directory.empty') }}</p>
        @else
            <ol class="directory-list">
                @foreach ($schools as $school)
                    <li class="feature-card directory-item">
                        <span class="directory-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="directory-main">
                            <h2><a href="{{ route('schools.show', $school->id) }}">{{ $school->public_name }}</a>@if ($school->verified) <span class="badge-verified">✓ {{ __('hybrid.verified') }}</span>@endif</h2>
                            <p class="directory-meta">{{ $school->city ?? $school->country_code }}@if ($school->categories) · {{ __('directory.categories') }}: {{ implode(', ', $school->categories) }}@endif</p>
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
        <p class="directory-note">{{ __('directory.rank_note') }}</p>
    </main>
</x-layouts.app>
