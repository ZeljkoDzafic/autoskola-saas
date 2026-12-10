<x-filament-panels::page>
    <a href="{{ route('practice.choose-school') }}">{{ __('onboarding.choose_school') }} →</a>
    <form method="get" class="practice-period">
        <label>{{ __('readiness.date') }} <input type="date" name="day" value="{{ $day->toDateString() }}" required></label>
        <label>{{ __('practice.fields.instructor_id') }}
            <select name="instructor">
                <option value="">{{ __('readiness.all') }}</option>
                @foreach ($instructors as $id => $name)
                    <option value="{{ $id }}" @selected($instructor === $id)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <x-filament::button type="submit">{{ __('reports.apply') }}</x-filament::button>
    </form>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

    @php
        $startH = 7; $endH = 21; $span = $endH - $startH;
        $mins = fn ($t) => (int) $t->format('G') * 60 + (int) $t->format('i');
        $lanes = $boardLessons->groupBy(fn ($l) => $l->instructor?->display_name ?? '—');
    @endphp
    <section class="dispatch" aria-label="{{ __('landing.board_title') }}">
        <div class="dispatch-scroll">
            <div class="dispatch-grid" style="--hour-w: {{ round(100 / $span, 4) }}%">
                <div class="dispatch-row dispatch-axis">
                    <div class="dispatch-who"><strong>{{ __('landing.board_title') }}</strong></div>
                    <div class="dispatch-scale" aria-hidden="true">
                        @foreach (range($startH, $endH - 1, 2) as $h)<span style="left: {{ ($h - $startH) / $span * 100 }}%">{{ sprintf('%02d:00', $h) }}</span>@endforeach
                    </div>
                </div>
                @forelse ($lanes as $name => $items)
                    <div class="dispatch-row">
                        <div class="dispatch-who"><strong>{{ $name }}</strong><span>{{ $items->pluck('vehicle.license_plate')->filter()->unique()->implode(', ') }}</span></div>
                        <div class="dispatch-track">
                            @foreach ($items as $l)
                                @php($from = max($startH * 60, $mins($l->starts_at))) @php($to = min($endH * 60, max($from + 30, $mins($l->ends_at))))
                                <a class="dispatch-block is-{{ $l->lesson_status->value }}" href="{{ route('filament.practice.resources.lessons.index') }}" style="left: {{ ($from - $startH * 60) / ($span * 60) * 100 }}%; width: {{ ($to - $from) / ($span * 60) * 100 }}%" title="{{ $l->enrollment?->student?->full_name }} · {{ __('portal.status.'.$l->lesson_status->value) }}">
                                    <strong>{{ $l->starts_at->format('H:i') }}</strong>
                                    <span>{{ $l->enrollment?->student?->full_name }}</span>
                                    <x-sign :status="$l->lesson_status->value">{{ __('portal.status.'.$l->lesson_status->value) }}</x-sign>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="dispatch-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </div>
        </div>
        <ul class="dispatch-legend">
            @foreach (['scheduled', 'completed', 'pending_approval', 'cancelled'] as $st)<li><x-sign :status="$st">{{ __('portal.status.'.$st) }}</x-sign></li>@endforeach
        </ul>
    </section>

    @foreach ([
        [__('landing.driving'), $lessons, 'filament.practice.resources.lessons.index'],
        [__('landing.theory'), $theory, 'filament.practice.resources.theory-classes.index'],
        [__('portal.exams'), $exams, 'filament.practice.resources.exams.index'],
    ] as [$title, $entries, $link])
        @continue($entries === null)
        <x-filament::section :heading="$title.' · '.$entries->total()">
            <div class="practice-register-table">
                <table>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr>
                                <td>{{ ($entry->getAttributes()['scheduled_at'] ?? null) ? $entry->scheduled_at->format('H:i') : $entry->starts_at->format('H:i') }}</td>
                                <td>{{ match ($link) {
                                    'filament.practice.resources.lessons.index' => $entry->enrollment?->student?->full_name ?? '—',
                                    'filament.practice.resources.theory-classes.index' => $entry->title,
                                    default => $entry->student?->full_name ?? '—',
                                } }}</td>
                            </tr>
                        @empty
                            <tr><td>{{ __('portal.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $entries->links() }}
            <x-slot name="footer"><a href="{{ route($link) }}">{{ __('readiness.open') }} →</a></x-slot>
        </x-filament::section>
    @endforeach

    @if ($vehicleAlerts->isNotEmpty())
        <x-filament::section :heading="__('fleet.alerts_heading')">
            <ul>
                @foreach ($vehicleAlerts as $row)
                    @foreach ($row['alerts'] as $alert)
                        <li><strong>{{ $row['vehicle']->license_plate }}</strong>: {{ __('fleet.alert.'.$alert['type']) }}
                            - {{ __('fleet.level.'.$alert['level']) }} ({{ $alert['date'] ? \Illuminate\Support\Carbon::parse($alert['date'])->format('d.m.Y.') : $alert['km'].' km' }})</li>
                    @endforeach
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
