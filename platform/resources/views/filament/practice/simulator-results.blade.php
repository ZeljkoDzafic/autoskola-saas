<x-filament-panels::page>
    <p class="smart-note">{{ __('simulator.disclaimer') }}</p>
    <x-filament::section>
        <label for="sim-student">{{ __('practice.fields.student_id') }}</label>
        <select id="sim-student" wire:model.live="studentId" class="fi-input">
            <option value="">-</option>
            @foreach ($students as $s)
                <option value="{{ $s->id }}">{{ $s->full_name }}</option>
            @endforeach
        </select>
    </x-filament::section>

    @if ($student === null)
        <p class="smart-note">{{ __('simulator.results.pick') }}</p>
    @else
        <x-filament::section :heading="$student->full_name">
            @if ($summary['sessions'] === 0)
                <p>{{ __('simulator.portal.no_sessions') }}</p>
            @else
                <p>{{ __('simulator.summary', ['sessions' => $summary['sessions'], 'passed' => $summary['passed'], 'minutes' => $summary['minutes']]) }}@if ($summary['pass_rate'] !== null) · {{ __('simulator.pass_rate', ['n' => $summary['pass_rate']]) }}@endif</p>
                <x-sim-chart :trend="$summary['trend']" />
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('simulator.top_violations')">
            <ul class="sim-list">
                @forelse ($summary['top_violations'] as $v)
                    <li><span>{{ __('simulator.violation.'.$v['type']) }}</span><span>{{ $v['count'] }} ({{ $v['share'] }}%)<span class="sim-meter" aria-hidden="true"><span style="width: {{ $v['share'] }}%"></span></span></span></li>
                @empty
                    <li>{{ __('portal.empty') }}</li>
                @endforelse
            </ul>
            @foreach ($recommendations as $reco)
                <p><x-sign tone="warn">{{ __('simulator.reco.'.$reco['topic']) }}</x-sign> {{ __('simulator.reco_count', ['n' => $reco['count']]) }}@if ($reco['lesson']) · {{ __('simulator.reco_lesson', ['title' => $reco['lesson']['title']]) }}@endif</p>
            @endforeach
        </x-filament::section>

        <x-filament::section :heading="__('simulator.portal.assigned')">
            <ul class="sim-list">
                @forelse ($assignments as $row)
                    <li><span>{{ $row['scenario']->title }}</span><x-sign :tone="$row['completed'] ? 'ok' : 'info'">{{ $row['passes'] }} / {{ $row['assignment']->required_passes }}</x-sign></li>
                @empty
                    <li>{{ __('portal.empty') }}</li>
                @endforelse
            </ul>
        </x-filament::section>

        <x-filament::section :heading="__('simulator.recent')">
            <div class="practice-register-table"><table>
                <thead><tr><th>{{ __('simulator.when') }}</th><th>{{ __('simulator.scenario') }}</th><th>{{ __('simulator.source_label') }}</th><th>{{ __('simulator.points') }}</th><th>{{ __('simulator.result') }}</th></tr></thead>
                <tbody>
                @forelse ($sessions as $s)
                    <tr><td>{{ $s->started_at->format('d.m.Y. H:i') }}</td><td>{{ $s->scenario_key }}</td><td>{{ __('simulator.source.'.$s->source) }}@if ($s->station_id) · {{ $s->station_id }}@endif</td><td>{{ $s->points }}</td>
                        <td><x-sign :tone="$s->passed ? 'ok' : 'stop'">{{ $s->passed ? __('simulator.passed') : __('simulator.failed') }}</x-sign></td></tr>
                @empty
                    <tr><td colspan="5">{{ __('portal.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </x-filament::section>

        <x-filament::section :heading="__('simulator.driving.portal_title')">
            <p>{{ __('simulator.driving.summary', ['sessions' => $driving['sessions'], 'minutes' => $driving['standalone_minutes'], 'unsigned' => $driving['unsigned']]) }}</p>
            @if ($driving['average'] !== null)
                <p>{{ __('simulator.driving.average') }}: {{ $driving['average'] }} / 5</p>
                <ul class="sim-list">
                    @foreach ($driving['skills'] as $skill => $avg)
                        <li><span>{{ __('simulator.skills.'.$skill) }}</span><span>{{ $avg }} / 5<span class="sim-meter" aria-hidden="true"><span style="width: {{ $avg * 20 }}%"></span></span></span></li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
