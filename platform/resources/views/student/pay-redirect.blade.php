<x-layouts.app :title="__('payonline.redirect_title')">
    <main class="shell portal-content" id="main">
        <h1>{{ __('payonline.redirect_title') }}</h1>
        <p>{{ __('payonline.redirect_notice') }}</p>
        <form method="post" action="{{ $checkout['action'] }}" rel="noopener">
            @foreach ($checkout['fields'] as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button class="button button-accent" type="submit">{{ __('payonline.continue') }}</button>
        </form>
        <p><a href="{{ route('student.invoices.index') }}">{{ __('payonline.back') }}</a></p>
    </main>
</x-layouts.app>
