<x-layouts.app :title="__('landing.directory')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
            <a class="button button-outline" href="{{ route('student.login-page') }}">{{ __('landing.features.students.link') }}</a>
        </header>
        <h1>{{ __('landing.directory') }}</h1>
        <p>{{ __('landing.features.schools.body') }}</p>
        @if ($schools->isEmpty())
            <p class="portal-empty">{{ __('portal.empty') }}</p>
        @else
            <ul class="directory-list">
                @foreach ($schools as $school)
                    <li class="directory-item">
                        <h2>{{ $school->public_name }}</h2>
                        <p>{{ $school->country_code }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-layouts.app>
