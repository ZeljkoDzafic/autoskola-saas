<x-layouts.app :title="__('profile.report_title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        </header>
        <h1>{{ __('profile.report_title') }}</h1>
        <p>{{ __('profile.report_intro') }}</p>
        @if (session('status') === 'sent')<p role="status" class="demo-banner">{{ __('profile.report_done') }}</p>@endif
        <form class="claim-form" method="post" action="{{ route('reports.store') }}">
            @csrf
            <label>{{ __('profile.report_kind') }}
                <select name="kind" required>
                    <option value="copyright">{{ __('profile.report_copyright') }}</option>
                    <option value="correction">{{ __('profile.report_correction') }}</option>
                    <option value="other">{{ __('profile.report_other') }}</option>
                </select>
            </label>
            <label>{{ __('profile.report_reference') }}<input name="reference" value="{{ old('reference') }}" maxlength="500" required></label>
            <label>{{ __('profile.message') }}<textarea name="message" rows="5" minlength="10" maxlength="4000" required>{{ old('message') }}</textarea></label>
            <label>{{ __('profile.contact_email') }}<input type="email" name="contact_email" value="{{ old('contact_email') }}" maxlength="160" required></label>
            <div class="hp-field" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
            <button class="button button-accent" type="submit">{{ __('profile.report_submit') }}</button>
        </form>
    </main>
</x-layouts.app>
