<x-layouts.app :title="__('apikeys.docs.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a></header>
        <h1>{{ __('apikeys.docs.title') }}</h1>
        <p>{{ __('apikeys.docs.intro') }}</p>
        <p>{{ __('apikeys.docs.auth') }}</p>
        <p><a href="{{ route('public.api-docs.contract') }}">{{ __('apikeys.docs.raw') }}</a></p>
        @foreach ($groups as $tag => $operations)
            <section class="feature-card">
                <h2>{{ $tag }}</h2>
                <ul class="portal-lines">
                    @foreach ($operations as $op)
                        <li data-operation="{{ $op['method'] }} {{ $op['path'] }}"><code>{{ strtoupper($op['method']) }} {{ $op['path'] }}</code><span>{{ $op['summary'] }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </main>
</x-layouts.app>
