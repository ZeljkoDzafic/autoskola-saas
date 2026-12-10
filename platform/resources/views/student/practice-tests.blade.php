<x-layouts.app :title="__('training.tests')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a>
        </header>
        <h1>{{ __('training.tests') }}</h1>

        @error('bank') <p role="alert">{{ $message }}</p> @enderror
        <div class="portal-grid">
            @forelse ($banks as $bank)
                <article class="feature-card">
                    <h2>{{ $bank->name }} · {{ $bank->category }}</h2>
                    <p>{{ $bank->description }}</p>
                    <p><small>{{ $bank->sourceLabel() }}</small></p>
                    <form method="post" action="{{ route('student.tests.start') }}">
                        @csrf
                        <input type="hidden" name="bank" value="{{ $bank->id }}">
                        <button class="button button-accent" type="submit">{{ __('training.start') }}</button>
                    </form>
                </article>
            @empty
                <p class="portal-empty">{{ __('training.no_questions') }}</p>
            @endforelse
        </div>

        @if ($attempts->isNotEmpty())
            <section class="feature-card training-history">
                <h2>{{ __('training.history') }}</h2>
                <ul>
                    @foreach ($attempts as $attempt)
                        <li><a href="{{ route('student.tests.show', $attempt->id) }}">
                            {{ $attempt->started_at->format('d.m.Y. H:i') }} ·
                            {{ $attempt->status === 'completed' ? $attempt->score.' / '.$attempt->max_score : __('training.resume') }}
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
</x-layouts.app>
