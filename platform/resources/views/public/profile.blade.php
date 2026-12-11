<x-layouts.app :title="$profile->name" :description="__('profile.meta', ['name' => $profile->name, 'city' => $profile->city])">
    <main class="shell portal-content directory" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('schools.directory') }}">&larr; {{ __('directory.back') }}</a>
        </header>
        <h1>{{ $profile->name }}</h1>
        <p><span class="unclaimed-badge">{{ __('profile.badge') }}</span></p>
        @if (session('status') === 'claim')<p role="status" class="demo-banner">{{ __('profile.claim_done') }}</p>@endif
        <p class="demo-banner" role="note">{{ __('profile.not_verified') }}</p>
        <section class="feature-card">
            <h2>{{ __('hybrid.contact') }}</h2>
            <dl class="practice-overview">
                <div><dt>{{ __('profile.city') }}</dt><dd>{{ $profile->city }}@if ($profile->municipality), {{ $profile->municipality }}@endif</dd></div>
                @if ($profile->address)<div><dt>{{ __('profile.address') }}</dt><dd>{{ $profile->address }}</dd></div>@endif
                @if ($profile->phone)<div><dt>{{ __('hybrid.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $profile->phone) }}">{{ $profile->phone }}</a></dd></div>@endif
                @if ($profile->email)<div><dt>{{ __('hybrid.email') }}</dt><dd><a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></dd></div>@endif
                @if ($profile->website && preg_match('#^https?://#i', $profile->website))<div><dt>{{ __('profile.website') }}</dt><dd><a href="{{ $profile->website }}" rel="nofollow noopener">{{ $profile->website }}</a></dd></div>@endif
                @if ($profile->categories)<div><dt>{{ __('directory.categories') }}</dt><dd>{{ implode(', ', $profile->categories) }}</dd></div>@endif
            </dl>
        </section>
        <p class="unclaimed-links">
            <a class="button button-accent" href="{{ route('profiles.claim', $profile->id) }}">{{ __('profile.claim_link') }}</a>
            <a href="{{ route('profiles.change', $profile->id) }}">{{ __('profile.change_link') }}</a>
        </p>
    </main>
</x-layouts.app>
