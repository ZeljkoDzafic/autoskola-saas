@php
    $schema = $offers === [] ? null : [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => config('app.name'),
        'applicationCategory' => 'BusinessApplication',
        'inLanguage' => app()->getLocale(),
        'offers' => $offers,
    ];
@endphp
<x-layouts.app :title="__('pricing.meta_title')" :description="__('pricing.meta_description')" :ogTitle="__('pricing.meta_title')" :ogDescription="__('pricing.meta_description')">
    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('css/pricing.css') }}">
        @if ($schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endif
    </x-slot:head>
    @include('partials.site-header')

    <main class="shell pr" id="main">
        <section class="pr-intro">
            <p class="eyebrow"><span aria-hidden="true"></span>{{ __('pricing.eyebrow') }}</p>
            <h1>{{ __('pricing.title') }}</h1>
            <p class="lead">{{ __('pricing.lead') }}</p>
        </section>

        @unless ($anyPrice)
            <p class="pr-pending" data-testid="pricing-pending">{{ __('pricing.pending') }}</p>
        @endunless

        <x-pricing.plans />

        <p class="pr-note">{{ __('pricing.tax_note') }}</p>

        @if (config('pricing.contact_email'))
            <section class="pr-contact" aria-labelledby="contact-h">
                <h2 id="contact-h">{{ __('pricing.contact_title') }}</h2>
                <p>{{ __('pricing.contact_text') }}</p>
                <a class="button button-accent" href="mailto:{{ config('pricing.contact_email') }}">{{ __('pricing.cta_contact') }}</a>
            </section>
        @endif
    </main>

    @include('partials.site-footer')
</x-layouts.app>
