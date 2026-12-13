<x-layouts.app :title="__('guardian.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a></header>
        <h1>{{ __('guardian.title') }}</h1>
        <p>{{ $student->first_name }} {{ mb_substr($student->last_name, 0, 1) }}. · {{ __('guardian.readonly') }}</p>
        <p><small>{{ __('guardian.valid_until', ['date' => $link->expires_at->setTimezone(config('app.timezone'))->format('d.m.Y.')]) }}</small></p>
        @php
            $passed = static fn (string $type) => $exams->contains(fn ($e) => $e->exam_type->value === $type && $e->exam_status->value === 'passed');
            $theoryDone = $passed('theory');
            $minutesTotal = $packages->sum('training_minutes');
            $minutesUsed = $packages->sum(fn ($p) => $p->consumed_minutes ?? 0);
            $drivingDone = $minutesTotal > 0 && $minutesUsed >= $minutesTotal;
            $examDone = $passed('practical');
            $stages = [
                [__('landing.steps.enroll.title'), 'done'],
                [__('landing.theory'), $theoryDone ? 'done' : 'current'],
                [__('landing.steps.drive.title'), $drivingDone ? 'done' : ($theoryDone || $minutesUsed > 0 ? 'current' : 'todo')],
                [__('landing.steps.exam.title'), $examDone ? 'done' : ($drivingDone ? 'current' : 'todo')],
            ];
        @endphp
        <section class="feature-card road-card" aria-labelledby="road-heading">
            <h2 id="road-heading">{{ __('landing.road_title') }}</h2>
            <x-road-progress :stages="$stages" />
            <i class="road-flag" aria-hidden="true"></i>
        </section>
        @foreach ($skills as $category => $map)
            @if (collect($map)->contains(fn ($row) => $row['level'] !== null))
                <section class="feature-card">
                    <h2>{{ __('wave4.skills.title') }} · {{ $category }}</h2>
                    <ul class="portal-lines">
                        @foreach ($map as $row)
                            <li><span>{{ __('wave4.skills.names.'.$row['skill']) }}</span><x-sign :tone="$row['level'] === null ? 'neutral' : ['warn', 'info', 'ok'][$row['level']]">{{ $row['level'] === null ? __('wave4.skills.unrated') : __('wave4.skills.level.'.$row['level']) }}</x-sign></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach
        <div class="portal-grid">
            @foreach ($packages as $package)
                <section class="feature-card gauge-card">
                    <h2>{{ __('readiness.training_minutes') }} · {{ $package->category }}</h2>
                    <x-gauge :value="$package->consumed_minutes ?? 0" :max="$package->training_minutes" :label="__('readiness.training_minutes')" unit="min" :caption="(string) max(0, $package->training_minutes - ($package->consumed_minutes ?? 0))" />
                </section>
            @endforeach
            <section class="feature-card">
                <h2>{{ __('landing.driving') }}</h2>
                <ul class="portal-lines">
                @forelse ($lessons as $lesson)
                    <li><time datetime="{{ $lesson->starts_at->toIso8601String() }}">{{ $lesson->starts_at->setTimezone(config('app.timezone'))->format('d.m.Y. H:i') }}</time><x-sign :status="$lesson->lesson_status->value">{{ __('portal.status.'.$lesson->lesson_status->value) }}</x-sign></li>
                @empty
                    <li class="portal-empty">{{ __('portal.empty') }}</li>
                @endforelse
                </ul>
            </section>
            <section class="feature-card">
                <h2>{{ __('simulator.portal.title') }}</h2>
                <ul class="portal-lines">
                    <li>{{ $sim['sessions'] === 0 ? __('simulator.portal.no_sessions') : __('simulator.summary', ['sessions' => $sim['sessions'], 'passed' => $sim['passed'], 'minutes' => $sim['minutes']]) }}</li>
                    <li>{{ __('simulator.driving.summary', ['sessions' => $driving['sessions'], 'minutes' => $driving['standalone_minutes'], 'unsigned' => $driving['unsigned']]) }}</li>
                </ul>
                <p class="directory-note">{{ __('simulator.disclaimer') }}</p>
            </section>
            <section class="feature-card">
                <h2>{{ __('portal.exams') }}</h2>
                <ul class="portal-lines">
                @forelse ($exams as $exam)
                    <li><span><time datetime="{{ $exam->scheduled_at->toIso8601String() }}">{{ $exam->scheduled_at->setTimezone(config('app.timezone'))->format('d.m.Y. H:i') }}</time> · {{ __('portal.exam_type.'.$exam->exam_type->value) }}</span><x-sign :status="$exam->exam_status->value">{{ __('portal.status.'.$exam->exam_status->value) }}</x-sign></li>
                @empty
                    <li class="portal-empty">{{ __('portal.empty') }}</li>
                @endforelse
                </ul>
            </section>
        </div>
    </main>
</x-layouts.app>
