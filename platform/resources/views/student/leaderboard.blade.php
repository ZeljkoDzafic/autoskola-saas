<x-layouts.app :title="__('wave4.leaderboard.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('wave4.leaderboard.title') }}</h1>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @error('leaderboard') <p role="alert">{{ $message }}</p> @enderror

        <div class="portal-grid">
            <section class="feature-card" aria-labelledby="streak-title">
                <h2 id="streak-title">{{ __('wave4.leaderboard.streak_title') }}</h2>
                <p><x-sign :tone="$streak > 0 ? 'ok' : 'neutral'">{{ trans_choice('wave4.leaderboard.streak', $streak, ['count' => $streak]) }}</x-sign></p>
                <h3>{{ __('wave4.leaderboard.badges') }}</h3>
                @forelse ($badges as $badge)
                    <p><x-sign tone="ok">{{ $badge['area'] }} · {{ $badge['percent'] }} %</x-sign></p>
                @empty
                    <p class="portal-empty">{{ __('wave4.leaderboard.badges_empty', ['answers' => config('training.badges.min_answers'), 'percent' => config('training.badges.min_percent')]) }}</p>
                @endforelse
            </section>

            <section class="feature-card" aria-labelledby="board-title">
                <h2 id="board-title">{{ __('wave4.leaderboard.week_title') }}</h2>
                <p>{{ __('wave4.leaderboard.privacy') }}</p>
                @if (! $eligible)
                    <p class="portal-empty">{{ __('wave4.leaderboard.rejected.not_eligible') }}</p>
                @elseif ($joined === null)
                    <form method="post" action="{{ route('student.leaderboard.join') }}">
                        @csrf
                        <button class="button button-accent" type="submit">{{ __('wave4.leaderboard.join') }}</button>
                    </form>
                @else
                    <p>{{ __('wave4.leaderboard.your_pseudonym') }}: <strong>{{ $joined->pseudonym }}</strong></p>
                    @if (! $board['shown'])
                        <p class="portal-empty">{{ __('wave4.leaderboard.not_enough', ['have' => $board['participants'], 'need' => $board['needed']]) }}</p>
                    @else
                        <ol class="portal-lines">
                            @foreach ($board['top'] as $row)
                                <li @if ($row['me']) aria-current="true" @endif><span>{{ $row['rank'] }}. {{ $row['pseudonym'] }}</span><b>{{ $row['points'] }}</b></li>
                            @endforeach
                        </ol>
                        @if ($board['me'] !== null && collect($board['top'])->doesntContain('me', true))
                            <p>{{ __('wave4.leaderboard.you_are', ['rank' => $board['me']['rank'], 'points' => $board['me']['points']]) }}</p>
                        @endif
                        <p><small>{{ __('wave4.leaderboard.points_explain') }}</small></p>
                    @endif
                    <form method="post" action="{{ route('student.leaderboard.leave') }}">
                        @csrf
                        <button class="button button-outline" type="submit">{{ __('wave4.leaderboard.leave') }}</button>
                    </form>
                @endif
            </section>
        </div>
    </main>
</x-layouts.app>
