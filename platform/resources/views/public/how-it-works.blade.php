@php
    $brand = (string) config('app.name');
    $howTo = collect($audiences)->map(fn ($a) => [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => $a['title'],
        'description' => $a['lead'],
        'inLanguage' => str_replace('_', '-', $locale),
        'step' => collect($a['steps'])->values()->map(fn ($s, $i) => array_filter([
            '@type' => 'HowToStep',
            'position' => $i + 1,
            'name' => $s['title'],
            'text' => $s['text'],
            'image' => $s['image']['src'] ?? null,
        ]))->all(),
    ])->values();
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all(),
    ];
    $pricingUrl = \Illuminate\Support\Facades\Route::has('pricing') ? route('pricing') : null;
    $title = __('how_it_works.meta_title', ['brand' => $brand]);
    $description = __('how_it_works.meta_description', ['brand' => $brand]);
@endphp
<x-layouts.app :title="__('how_it_works.eyebrow')" :description="$description" :ogTitle="$title" :ogDescription="$description">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/how-it-works.css') }}">
        @foreach($howTo as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endforeach
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </x-slot:head>

    @include('partials.site-header')

    <main id="main" class="hiw">
        <section class="hiw-intro">
            <p class="hiw-eyebrow">{{ __('how_it_works.eyebrow') }}</p>
            <h1>{{ __('how_it_works.title') }}</h1>
            <p class="hiw-lead">{{ __('how_it_works.lead', ['brand' => $brand]) }}</p>
            <nav class="hiw-btns" aria-label="{{ __('how_it_works.jump_label') }}">
                <a class="button button-accent button-lg" href="#kandidati">{{ __('how_it_works.audience_student') }}</a>
                <a class="button button-outline button-lg" href="#skole">{{ __('how_it_works.audience_school') }}</a>
            </nav>
            <p class="hiw-fine">{{ __('how_it_works.demo_note') }}</p>
        </section>

        <section class="hiw-product-video" aria-labelledby="video-h">
            <h2 id="video-h">{{ __('how_it_works.video_heading') }}</h2>
            <div class="hiw-video">
                <x-video-embed :provider="$video['provider']" :id="$video['id']" :title="__('how_it_works.video_title', ['brand' => $brand])" :poster="$video['poster']" :poster-width="$video['poster_width']" :poster-height="$video['poster_height']" :transcript="$video['transcript']" :credit="$video['id'] ? __('how_it_works.video_music', ['track' => $video['music']]) : null" :lang="$locale" />
            </div>
        </section>

        @foreach($audiences as $key => $a)
            @php $anchor = $key === 'student' ? 'kandidati' : 'skole'; @endphp
            <section class="hiw-audience" id="{{ $anchor }}" aria-labelledby="{{ $anchor }}-h">
                <h2 id="{{ $anchor }}-h">{{ $a['title'] }}</h2>
                <p class="hiw-audience-lead">{{ $a['lead'] }}</p>
                <ol class="hiw-steps">
                    @foreach($a['steps'] as $i => $step)
                        <li class="hiw-step">
                            <div class="hiw-copy">
                                <span class="hiw-num">{{ __('how_it_works.step', ['n' => $i + 1]) }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['text'] }}</p>
                            </div>
                            @if($step['image'])
                                <img @class(['hiw-shot', 'hiw-shot--phone' => $step['image']['phone']]) src="{{ $step['image']['src'] }}" srcset="{{ $step['image']['srcset'] }}" width="{{ $step['image']['width'] }}" height="{{ $step['image']['height'] }}" alt="{{ $step['alt'] }}" loading="lazy" decoding="async">
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endforeach

        <section class="hiw-cta" aria-labelledby="cta-h">
            <h2 id="cta-h">{{ __('how_it_works.cta_title') }}</h2>
            <p>{{ __('how_it_works.cta_lead') }}</p>
            <div class="hiw-cta-grid">
                <div>
                    <h3>{{ __('how_it_works.audience_student') }}</h3>
                    <div class="hiw-btns">
                        <a class="button button-accent" href="{{ route('student.login-page') }}">{{ __('how_it_works.cta_student') }}</a>
                        <a class="button button-outline" href="{{ route('schools.directory') }}">{{ __('how_it_works.cta_directory') }}</a>
                        <a class="button button-outline" href="{{ route('demo.intro') }}">{{ __('how_it_works.cta_demo') }}</a>
                    </div>
                </div>
                <div>
                    <h3>{{ __('how_it_works.audience_school') }}</h3>
                    <div class="hiw-btns">
                        <a class="button button-dark" href="{{ route('filament.practice.auth.login') }}">{{ __('how_it_works.cta_school') }}</a>
                        @if($pricingUrl)<a class="button button-outline" href="{{ $pricingUrl }}">{{ __('how_it_works.cta_pricing') }}</a>@endif
                    </div>
                </div>
            </div>
        </section>

        <section class="hiw-faq" aria-labelledby="faq-h">
            <h2 id="faq-h">{{ __('how_it_works.faq_title') }}</h2>
            @foreach($faq as $item)
                <details>
                    <summary>{{ $item['q'] }}</summary>
                    <p>{{ $item['a'] }}</p>
                </details>
            @endforeach
        </section>
    </main>

    @include('partials.site-footer')
</x-layouts.app>
