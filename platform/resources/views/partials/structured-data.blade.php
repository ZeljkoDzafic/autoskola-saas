{{-- Organization, WebSite and SoftwareApplication JSON-LD for the home page (schema.org). No Offer: prices are
     published on the pricing page, not duplicated here. No ratings, no social profiles. --}}
@php
    $brand = (string) config('app.name');
    $graph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => url('/').'#organization', 'name' => $brand, 'url' => url('/'), 'logo' => asset('icons/icon-512.png')],
            ['@type' => 'WebSite', '@id' => url('/').'#website', 'url' => url('/'), 'name' => $brand, 'inLanguage' => str_replace('_', '-', app()->getLocale()), 'publisher' => ['@id' => url('/').'#organization']],
            ['@type' => 'SoftwareApplication', 'name' => $brand, 'url' => url('/'), 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'description' => __('landing.description'), 'inLanguage' => ['sr', 'bs', 'hr', 'sl', 'mk', 'en'], 'publisher' => ['@id' => url('/').'#organization']],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
