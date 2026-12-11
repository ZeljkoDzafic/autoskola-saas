<x-layouts.app :title="__('training.demo.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('student.login-page') }}">{{ __('landing.features.students.link') }}</a>
        </header>
        <h1>{{ __('training.demo.title') }}</h1>
        <p class="demo-banner" role="note"><strong>{{ __('training.demo.badge') }}</strong> {{ __('training.demo.disclaimer') }}</p>
        <section class="feature-card">
            <h2>{{ __('training.demo.how_title') }}</h2>
            <ul>
                <li>{{ __('training.demo.how_1', ['count' => $count]) }}</li>
                <li>{{ __('training.demo.how_2') }}</li>
                <li>{{ __('training.demo.how_3') }}</li>
            </ul>
            <form method="post" action="{{ route('demo.start') }}">
                @csrf
                <button class="button button-accent" type="submit">{{ __('training.demo.start') }}</button>
            </form>
        </section>
    </main>
</x-layouts.app>
