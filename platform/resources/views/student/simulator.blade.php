<x-layouts.app :title="__('simulator.portal.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('simulator.portal.title') }}</h1>
        <p class="smart-note">{{ __('simulator.disclaimer') }}</p>

        <section class="feature-card" aria-labelledby="sim-run">
            <h2 id="sim-run">{{ __('simulator.portal.run') }}</h2>
            @if ($launchUrl)
                <iframe class="sim-frame" src="{{ $launchUrl }}" title="{{ __('simulator.portal.frame_title') }}" sandbox="allow-scripts allow-same-origin" referrerpolicy="no-referrer" allow="gamepad"></iframe>
                <p class="smart-note">{{ __('simulator.portal.code_note') }}</p>
            @else
                <p>{{ __('simulator.portal.run_hint') }}</p>
                <form method="post" action="{{ route('student.simulator.start') }}">
                    @csrf
                    <button type="submit" class="button button-accent">{{ __('simulator.portal.start') }}</button>
                </form>
            @endif
        </section>

        @if (count($recommendations) > 0)
            <section class="feature-card" aria-labelledby="sim-reco">
                <h2 id="sim-reco">{{ __('simulator.portal.recommendations') }}</h2>
                <ul class="sim-list">
                    @foreach ($recommendations as $reco)
                        <li><x-sign tone="warn">{{ __('simulator.reco.'.$reco['topic']) }}</x-sign><span>{{ __('simulator.reco_count', ['n' => $reco['count']]) }}@if ($reco['scenario']) · {{ $reco['scenario']['title'] }}@endif @if ($reco['lesson']) · <a href="{{ route('student.learning.lesson', ['lesson' => $reco['lesson']['id']]) }}">{{ __('simulator.reco_lesson', ['title' => $reco['lesson']['title']]) }}</a>@endif</span></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if (count($assignments) > 0)
            <section class="feature-card" aria-labelledby="sim-assigned">
                <h2 id="sim-assigned">{{ __('simulator.portal.assigned') }}</h2>
                <ul class="sim-list">
                    @foreach ($assignments as $row)
                        <li><span>{{ $row['scenario']->title }}@if ($row['assignment']->due_on) · {{ __('simulator.due') }} {{ $row['assignment']->due_on->format('d.m.Y.') }}@endif</span>
                            <x-sign :tone="$row['completed'] ? 'ok' : 'info'">{{ $row['passes'] }} / {{ $row['assignment']->required_passes }}</x-sign></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="feature-card" aria-labelledby="sim-results">
            <h2 id="sim-results">{{ __('simulator.portal.results') }}</h2>
            @if ($summary['sessions'] === 0)
                <p>{{ __('simulator.portal.no_sessions') }}</p>
            @else
                <p>{{ __('simulator.summary', ['sessions' => $summary['sessions'], 'passed' => $summary['passed'], 'minutes' => $summary['minutes']]) }}</p>
                <x-sim-chart :trend="$summary['trend']" />
                @if (count($summary['top_violations']) > 0)
                    <h3>{{ __('simulator.top_violations') }}</h3>
                    <ul class="sim-list">
                        @foreach ($summary['top_violations'] as $v)
                            <li><span>{{ __('simulator.violation.'.$v['type']) }}</span><span>{{ $v['count'] }} ({{ $v['share'] }}%)</span></li>
                        @endforeach
                    </ul>
                @endif
                <h3>{{ __('simulator.recent') }}</h3>
                <ul class="sim-list">
                    @foreach ($sessions as $s)
                        <li><span><time datetime="{{ $s->started_at->toIso8601String() }}">{{ $s->started_at->format('d.m.Y. H:i') }}</time> · {{ $s->scenario_key }} · {{ __('simulator.source.'.$s->source) }}</span>
                            <x-sign :tone="$s->passed ? 'ok' : 'stop'">{{ $s->points }} · {{ $s->passed ? __('simulator.passed') : __('simulator.failed') }}</x-sign></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="feature-card" aria-labelledby="sim-driving">
            <h2 id="sim-driving">{{ __('simulator.driving.portal_title') }}</h2>
            @forelse ($drivingSessions as $d)
                <article>
                    <p><time datetime="{{ $d->driven_on->toDateString() }}">{{ $d->driven_on->format('d.m.Y.') }}</time> · {{ $d->duration_minutes }} min {{ $d->instructor ? '· '.$d->instructor->display_name : '' }} {{ $d->averageRating() !== null ? '· '.__('simulator.driving.average').' '.$d->averageRating().'/5' : '' }}</p>
                    @if ($d->notes)<p class="announcement-text">{{ $d->notes }}</p>@endif
                    @if ($d->isSigned() && $d->student_signed_at === null)
                        <form method="post" action="{{ route('student.simulator.sign', $d->id) }}">@csrf<button type="submit" class="button button-outline">{{ __('simulator.driving.confirm') }}</button></form>
                    @elseif ($d->student_signed_at !== null)
                        <x-sign tone="ok">{{ __('simulator.driving.confirmed') }}</x-sign>
                    @else
                        <x-sign tone="neutral">{{ __('simulator.driving.awaiting') }}</x-sign>
                    @endif
                </article>
            @empty
                <p>{{ __('simulator.driving.empty') }}</p>
            @endforelse
        </section>
    </main>
</x-layouts.app>
