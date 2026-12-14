<footer class="site-footer">
    <div class="shell footer-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        <a href="{{ route('how-it-works') }}">{{ __('landing.how') }}</a>
        <a href="{{ route('contact') }}">{{ __('landing.contact') }}</a>
        <a href="{{ route('reports.form') }}">{{ __('profile.report_link') }}</a>
        <a href="{{ route('filament.platform.auth.login') }}">{{ __('landing.admin') }} <span aria-hidden="true">↗</span></a>
    </div>
</footer>
