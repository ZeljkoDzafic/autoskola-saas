<x-layouts.app :title="__('operations.key')">
    <main class="shell portal-content" id="main">
        <h1>{{ __('operations.key') }}</h1>
        <p>{{ __('operations.key_once') }}</p>
        <textarea aria-label="{{ __('operations.key') }}" cols="52" rows="4" readonly>{{ $key }}</textarea>
        <p><a href="{{ route('filament.platform.pages.operacije') }}">{{ __('operations.title') }}</a></p>
    </main>
</x-layouts.app>
