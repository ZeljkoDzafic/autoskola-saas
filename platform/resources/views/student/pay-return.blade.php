<x-layouts.app :title="__('payonline.title')">
    <main class="shell portal-content" id="main">
        <h1>{{ __('payonline.title') }}</h1>
        <p role="status"><x-sign :tone="$success ? 'info' : 'warn'">{{ $success ? __('payonline.return.success') : __('payonline.return.cancelled') }}</x-sign></p>
        <p><a class="button button-outline" href="{{ route('student.invoices.index') }}">{{ __('payonline.back') }}</a></p>
    </main>
</x-layouts.app>
