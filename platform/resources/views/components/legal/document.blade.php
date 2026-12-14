@props(['page', 'title', 'description' => null])
@php
    $reviewed = (bool) config('legal.reviewed');
    $locale = app()->getLocale();
    $pagePath = '/'.\App\Support\Legal\LegalPages::PATHS[$page];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @if($description)<meta name="description" content="{{ $description }}">@endif
    @unless($reviewed)<meta name="robots" content="noindex,follow">@endunless
    @include('partials.brand-head')
    <link rel="stylesheet" href="{{ asset('css/legal.css') }}">
</head>
<body class="public-site">
    <a class="skip-link" href="#main">{{ __('landing.skip') }}</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <div class="header-tools">
                <details class="language">
                    <summary class="button button-outline" aria-label="{{ __('landing.language') }}: {{ strtoupper($locale) }}">{{ strtoupper($locale) }} <span aria-hidden="true">⌄</span></summary>
                    <form method="post" action="{{ route('locale.update') }}">
                        @csrf
                        <input type="hidden" name="next" value="{{ $pagePath }}">
                        @foreach (['sr' => 'Srpski', 'bs' => 'Bosanski', 'hr' => 'Hrvatski', 'sl' => 'Slovenščina', 'mk' => 'Македонски', 'en' => 'English'] as $code => $name)
                            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if ($locale === $code) aria-current="true" @endif>{{ $name }}</button>
                        @endforeach
                    </form>
                </details>
            </div>
        </div>
    </header>
    <main id="main" class="shell legal">
        @unless($reviewed)
            <div class="legal-banner" role="note" data-legal-draft-banner>
                <strong>{{ __('legal.banner_title') }}</strong>
                <span>{{ __('legal.banner_text', ['pending' => config('legal.pending_tag')]) }}</span>
            </div>
        @endunless
        <nav class="legal-nav" aria-label="{{ __('legal.nav_label') }}">
            @foreach(\App\Support\Legal\LegalPages::keys() as $key)
                <a href="{{ \App\Support\Legal\LegalPages::url($key) }}" @if($key === $page) aria-current="page" @endif>{{ __('legal.nav.'.$key) }}</a>
            @endforeach
        </nav>
        {{ $slot }}
        <p class="legal-meta">{{ __('legal.version_line', ['version' => config('legal.version'), 'date' => config('legal.updated_at')]) }}</p>
    </main>
    <footer class="site-footer">
        <div class="shell footer-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <x-legal.links />
        </div>
    </footer>
</body>
</html>
