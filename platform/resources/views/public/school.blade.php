<x-layouts.app :title="$school->public_name">
    <main class="shell portal-content directory" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('schools.directory') }}">&larr; {{ __('directory.back') }}</a>
        </header>
        <h1>{{ $school->public_name }}</h1>
        @if ($school->verified)<p><span class="badge-verified">✓ {{ __('hybrid.verified') }}</span></p>@endif
        <p class="directory-meta">{{ $school->city ?? $school->country_code }}@if ($school->categories) · {{ __('directory.categories') }}: {{ implode(', ', $school->categories) }}@endif</p>
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org', '@type' => 'DrivingSchool', 'name' => $school->public_name,
            'url' => route('schools.show', $school->id),
            'description' => $school->description, 'telephone' => $school->contact_phone, 'email' => $school->contact_email, 'openingHours' => $school->opening_hours,
            'address' => $school->city ? ['@type' => 'PostalAddress', 'addressLocality' => $school->city, 'addressCountry' => $school->country_code] : null,
            'image' => count($gallery) > 0 ? route('schools.gallery.image', [$school->id, $gallery[0]->id]) : null,
            'aggregateRating' => $school->rating_count > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => $school->rating_avg, 'reviewCount' => $school->rating_count, 'bestRating' => 5] : null,
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @if ($school->description)<section class="feature-card"><h2>{{ __('hybrid.about') }}</h2><p>{{ $school->description }}</p></section>@endif
        @if ($school->contact_phone || $school->contact_email || $school->opening_hours)
            <section class="feature-card">
                <h2>{{ __('hybrid.contact') }}</h2>
                <dl class="practice-overview">
                    @if ($school->contact_phone)<div><dt>{{ __('hybrid.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->contact_phone) }}">{{ $school->contact_phone }}</a></dd></div>@endif
                    @if ($school->contact_email)<div><dt>{{ __('hybrid.email') }}</dt><dd><a href="mailto:{{ $school->contact_email }}">{{ $school->contact_email }}</a></dd></div>@endif
                    @if ($school->opening_hours)<div><dt>{{ __('hybrid.hours') }}</dt><dd>{{ $school->opening_hours }}</dd></div>@endif
                </dl>
            </section>
        @endif
        @if (count($gallery) > 0)
            <section class="feature-card gallery" aria-labelledby="gallery-title">
                <h2 id="gallery-title">{{ __('gallery.public_title') }}</h2>
                <ul class="gallery-grid">
                    @foreach ($gallery as $photo)
                        <li><figure>
                            <img src="{{ route('schools.gallery.image', [$school->id, $photo->id]) }}" width="{{ $photo->width }}" height="{{ $photo->height }}" loading="lazy" decoding="async" alt="{{ $photo->caption ?? __('gallery.alt', ['name' => $school->public_name]) }}">
                            @if ($photo->caption)<figcaption>{{ $photo->caption }}</figcaption>@endif
                        </figure></li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if ($prices->isNotEmpty())
            <section class="feature-card prices" aria-labelledby="prices-title">
                <h2 id="prices-title">{{ __('gallery.prices_title') }}</h2>
                <ul class="price-list">
                    @foreach ($prices as $price)
                        <li><span>{{ $price->name }}@if ($price->category) <small>({{ $price->category }})</small>@endif</span><strong>{{ number_format((float) $price->amount, 2, ',', '.') }} {{ $price->currency }}</strong></li>
                    @endforeach
                </ul>
                <p class="directory-meta">{{ __('gallery.prices_note') }}</p>
            </section>
        @endif
        <p><a class="button button-accent" href="{{ route('student.login-page') }}">{{ __('hybrid.book') }} <span aria-hidden="true">→</span></a></p>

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
