<footer class="site-footer">
    <div class="shell footer-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        @auth
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="button button-outline" type="submit">{{ __('landing.logout') }}</button>
            </form>
        @endauth
        <x-legal.links :keys="['terms', 'privacy', 'cookies', 'imprint', 'request']" />
        <a href="{{ route('pricing') }}">{{ __('pricing.nav') }}</a>
        <a href="{{ route('how-it-works') }}">{{ __('landing.how') }}</a>
        <a href="{{ route('contact') }}">{{ __('landing.contact') }}</a>
        <a href="{{ route('reports.form') }}">{{ __('profile.report_link') }}</a>
        <a href="{{ route('filament.platform.auth.login') }}">{{ __('landing.admin') }} <span aria-hidden="true">↗</span></a>
    </div>
</footer>
