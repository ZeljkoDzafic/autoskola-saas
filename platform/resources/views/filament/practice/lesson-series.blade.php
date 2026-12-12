<x-filament-panels::page>
    <p class="smart-note">{{ __('wave4.series.note') }}</p>
    <x-filament::section :heading="__('wave4.series.form')">
        <form wire:submit="submit" class="wave4-form">
            <label>{{ __('practice.fields.student_id') }}
                <select wire:model="enrollmentId" required>
                    <option value="">-</option>
                    @foreach ($enrollments as $enrollment)
                        <option value="{{ $enrollment->id }}">{{ $enrollment->student->full_name }} ({{ $enrollment->category }})</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('wave4.series.instructor') }}
                <select wire:model="instructorId" required><option value="">-</option>@foreach ($instructors as $i)<option value="{{ $i->id }}">{{ $i->display_name }}</option>@endforeach</select>
            </label>
            <label>{{ __('wave4.series.vehicle') }}
                <select wire:model="vehicleId" required><option value="">-</option>@foreach ($vehicles as $v)<option value="{{ $v->id }}">{{ $v->license_plate }} ({{ $v->category }})</option>@endforeach</select>
            </label>
            <fieldset>
                <legend>{{ __('wave4.series.weekdays') }}</legend>
                @foreach (range(1, 7) as $day)
                    <label class="wave4-check"><input type="checkbox" wire:model="weekdays" value="{{ $day }}"> {{ __('wave4.weekday.'.$day) }}</label>
                @endforeach
            </fieldset>
            <label>{{ __('wave4.series.start_date') }}<input type="date" wire:model="startDate" required></label>
            <label>{{ __('wave4.series.time') }}<input type="time" wire:model="time" required></label>
            <label>{{ __('wave4.series.duration') }}<input type="number" wire:model="duration" min="15" max="240" required></label>
            <label>{{ __('wave4.series.weeks') }}<input type="number" wire:model="weeks" min="1" max="26" required></label>
            <button type="submit" class="fi-btn">{{ __('wave4.series.create') }}</button>
            @foreach (['enrollmentId', 'instructorId', 'vehicleId', 'startDate', 'time', 'duration', 'weeks', 'weekdays'] as $field)
                @error($field)<p role="alert">{{ $message }}</p>@enderror
            @endforeach
        </form>
    </x-filament::section>

    @if ($report !== null)
        <x-filament::section :heading="__('wave4.series.report')">
            <p><strong>{{ __('wave4.series.created', ['count' => $report['created']]) }}</strong></p>
            @if ($report['truncated'])<p>{{ __('wave4.series.truncated') }}</p>@endif
            @if ($report['skipped'] !== [])
                <p>{{ __('wave4.series.skipped') }}</p>
                <ul>@foreach ($report['skipped'] as $row)<li>{{ $row['at'] }}: {{ __('wave4.series.reason.'.$row['reason']) }}</li>@endforeach</ul>
            @endif
        </x-filament::section>
    @endif

    <x-filament::section :heading="__('wave4.series.recent')">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('practice.fields.student_id') }}</th><th>{{ __('wave4.series.first') }}</th><th>{{ __('wave4.series.future') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($series as $row)
                <tr>
                    <td>{{ $row['student'] }}</td><td>{{ $row['first'] }}</td><td>{{ $row['future'] }}</td>
                    <td>@if ($row['future'] > 0)<button type="button" class="fi-btn" wire:click="cancelSeries('{{ $row['id'] }}')" wire:confirm="{{ __('wave4.series.cancel_confirm') }}">{{ __('wave4.series.cancel') }}</button>@endif</td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('wave4.series.none') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
