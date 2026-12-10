<x-layouts.app :title="__('onboarding.choose_school')">
    <main class="shell portal-content" id="main">
        <h1>{{ __('onboarding.choose_school') }}</h1>
        <div class="portal-grid">
            @foreach ($schools as $school)
                <form class="feature-card" method="post" action="{{ route('practice.choose-school.store') }}">
                    @csrf
                    <input type="hidden" name="school" value="{{ $school->id }}">
                    <h2>{{ $school->public_name }}</h2>
                    <button class="button button-accent" type="submit">{{ __('readiness.open') }} →</button>
                </form>
            @endforeach
        </div>
    </main>
</x-layouts.app>
