<x-layouts.app :title="__('assignments.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('assignments.title') }}</h1>
        <div class="portal-grid">
            @forelse ($assignments as $assignment)
                <article class="feature-card">
                    <small>{{ $assignment->theoryClass?->title }}</small>
                    <h2>{{ $assignment->title }}</h2>
                    <p class="announcement-text">{{ $assignment->instructions }}</p>
                    @if ($assignment->material_url && str_starts_with($assignment->material_url, 'https://'))
                        <a href="{{ $assignment->material_url }}" rel="noreferrer">{{ __('assignments.material') }} ↗</a>
                    @endif
                    @if ($assignment->due_at)
                        <p>{{ __('assignments.due') }} · <time datetime="{{ $assignment->due_at->toIso8601String() }}">{{ $assignment->due_at->format('d.m.Y. H:i') }}</time></p>
                    @endif
                    @if ($assignment->submitted)
                        <strong>{{ __('assignments.done') }}</strong>
                    @elseif ($assignment->due_at?->isPast())
                        <strong>{{ __('assignments.closed') }}</strong>
                    @else
                        <form method="post" action="{{ route('student.assignments.submit', $assignment->id) }}">
                            @csrf
                            <button type="submit" class="button button-accent">{{ __('assignments.complete') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="portal-empty">{{ __('portal.empty') }}</p>
            @endforelse
        </div>
        {{ $assignments->links() }}
    </main>
</x-layouts.app>
