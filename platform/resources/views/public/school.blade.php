<x-layouts.app :title="$school->public_name">
    <main class="shell portal-content directory" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('schools.directory') }}">&larr; {{ __('directory.back') }}</a>
        </header>
        <h1>{{ $school->public_name }}</h1>
        <p class="directory-meta">{{ $school->city ?? $school->country_code }}@if ($school->categories) · {{ __('directory.categories') }}: {{ implode(', ', $school->categories) }}@endif</p>

        <div class="portal-grid">
            <section class="feature-card">
                <h2>{{ __('directory.rating') }}</h2>
                <x-rating :value="$school->rating_avg" :count="$school->rating_count" />
            </section>
            <section class="feature-card">
                <h2>{{ __('directory.pass_rate') }}</h2>
                @if ($school->pass_rate !== null)
                    <p class="directory-big">{{ rtrim(rtrim(number_format($school->pass_rate, 1, ',', ''), '0'), ',') }} %</p>
                    <p class="directory-meta">{{ __('directory.pass_hint', ['count' => $school->exams_total]) }}</p>
                @else
                    <p class="directory-meta">{{ __('directory.few_exams') }}</p>
                @endif
            </section>
        </div>

        <h2>{{ __('directory.reviews_title') }}</h2>
        @forelse ($reviews as $review)
            <article class="feature-card directory-review">
                <x-rating :value="(float) $review->rating" :count="null" />
                @if ($review->body)<p>{{ $review->body }}</p>@endif
                <time class="directory-meta" datetime="{{ \Illuminate\Support\Carbon::parse($review->created_at)->toDateString() }}">{{ \Illuminate\Support\Carbon::parse($review->created_at)->format('d.m.Y.') }}</time>
            </article>
        @empty
            <p class="portal-empty">{{ __('directory.no_reviews') }}</p>
        @endforelse
        <p class="directory-note">{{ __('directory.rank_note') }}</p>
    </main>
</x-layouts.app>
