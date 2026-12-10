<x-layouts.app :title="__('privacy.scheduled.title')">
    <main class="shell portal-content" id="main">
        <h1>{{ __('privacy.scheduled.title') }}</h1>
        <p role="status">{{ __('privacy.scheduled.body', ['date' => \Illuminate\Support\Carbon::parse($date)->format('d.m.Y.')]) }}</p>
    </main>
</x-layouts.app>
