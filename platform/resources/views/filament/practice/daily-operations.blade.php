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
