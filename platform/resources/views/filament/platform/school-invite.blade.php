<x-layouts.app :title="__('onboarding.invite')">
    <main class="shell portal-content" id="main">
        <h1>{{ __('onboarding.invite') }}</h1>
        <p>{{ __('onboarding.one_day') }}</p>
        <textarea aria-label="{{ __('onboarding.invite') }}" cols="52" rows="4" readonly>{{ $link }}</textarea>
        <p><a href="{{ route('filament.platform.pages.operacije') }}">{{ __('operations.title') }}</a></p>
    </main>
</x-layouts.app>
