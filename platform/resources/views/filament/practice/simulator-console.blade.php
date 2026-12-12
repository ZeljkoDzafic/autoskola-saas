<x-filament-panels::page>
    <p class="smart-note">{{ __('simulator.console.hint') }}</p>
    <x-filament::section :heading="__('simulator.console.start')">
        <form wire:submit="prepare" class="simulator-console-form">
            <label for="con-student">{{ __('practice.fields.student_id') }}</label>
            <select id="con-student" wire:model="studentId" class="fi-input" required>
                <option value="">-</option>
                @foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->full_name }}</option>@endforeach
            </select>
            <label for="con-scenario">{{ __('simulator.assignments.scenario') }}</label>
            <select id="con-scenario" wire:model="scenarioId" class="fi-input" required>
                <option value="">-</option>
                @foreach ($scenarios as $sc)<option value="{{ $sc->id }}">{{ $sc->title }}</option>@endforeach
            </select>
            <button type="submit" class="fi-btn">{{ __('simulator.console.prepare') }}</button>
        </form>
        @if ($code)
            <div class="portal-reminder" role="status">
                <strong>{{ __('simulator.console.code') }}</strong>
                <input type="text" readonly value="{{ $code }}" onfocus="this.select()">
                <a href="{{ $launchUrl }}" rel="noreferrer">{{ __('simulator.console.open_station') }}</a>
                <p class="smart-note">{{ __('simulator.console.code_note') }}</p>
            </div>
        @endif
    </x-filament::section>
    <x-filament::section :heading="__('simulator.console.recent')">
        <p class="smart-note">{{ __('simulator.console.offline_note') }}</p>
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('simulator.when') }}</th><th>{{ __('practice.fields.student_id') }}</th><th>{{ __('simulator.scenario') }}</th><th>{{ __('simulator.source_label') }}</th><th>{{ __('simulator.points') }}</th><th>{{ __('simulator.result') }}</th></tr></thead>
            <tbody>
            @forelse ($recent as $s)
                <tr><td>{{ $s->started_at->format('d.m.Y. H:i') }}</td><td>{{ $names[$s->student_id]?->full_name ?? '-' }}</td><td>{{ $s->scenario_key }}</td><td>{{ $s->station_id }}</td><td>{{ $s->points }}</td>
                    <td><x-sign :tone="$s->passed ? 'ok' : 'stop'">{{ $s->passed ? __('simulator.passed') : __('simulator.failed') }}</x-sign></td></tr>
            @empty
                <tr><td colspan="6">{{ __('portal.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
