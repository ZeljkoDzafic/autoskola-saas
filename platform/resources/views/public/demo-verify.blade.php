<x-layouts.app :title="__('training.demo.verify.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        </header>
        <h1>{{ __('training.demo.verify.title') }}</h1>
        <p class="demo-banner" role="note"><strong>{{ __('training.demo.badge') }}</strong> {{ __('training.demo.verify.lead', ['email' => $email]) }}</p>
        @if (session('verify_sent')) <p role="status">{{ __('training.demo.verify.sent') }}</p> @endif
        @if (session('verify_limited')) <p role="alert">{{ __('training.demo.verify.limited') }}</p> @endif
        <section class="feature-card">
            <p>{{ __('training.demo.verify.hint') }}</p>
            <form class="demo-form" method="post" action="{{ route('demo.verify.resend') }}">
                @csrf
                <button class="button button-outline" type="submit">{{ __('training.demo.verify.resend') }}</button>
            </form>
        </section>
    </main>
</x-layouts.app>
