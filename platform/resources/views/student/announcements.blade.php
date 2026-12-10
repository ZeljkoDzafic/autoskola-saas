<x-layouts.app :title="__('operations.messages')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('operations.messages') }}</h1>

        <form method="post" action="{{ route('student.announcements.preferences') }}">
            @csrf
            <input type="hidden" name="marketing" value="{{ $optedIn ? '0' : '1' }}">
            <button type="submit" class="button button-outline">{{ __('operations.'.($optedIn ? 'opt_out' : 'opt_in')) }}</button>
        </form>
        <div class="portal-grid">
            @forelse ($messages as $message)
                <article class="feature-card">
                    <small>{{ __('operations.kind.'.$message->kind) }}</small>
                    <h2>{{ $message->title }}</h2>
                    <p class="announcement-text">{{ $message->body }}</p>
                    @if ($message->read_at)
                        <small>{{ __('readiness.read') }}</small>
                    @else
                        <form method="post" action="{{ route('student.announcements.read', $message->id) }}">
                            @csrf
                            <button class="button button-outline" type="submit">{{ __('readiness.mark_read') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="portal-empty">{{ __('portal.empty') }}</p>
            @endforelse
        </div>
    </main>
</x-layouts.app>
