<x-filament-panels::page>
    <form method="get" class="practice-period">
        <label>{{ __('scheduling.export_year') }} <input type="number" name="year" value="{{ $year }}" min="1900" max="2100" required></label>
        <x-filament::button type="submit">{{ __('reports.apply') }}</x-filament::button>
        <x-filament::button tag="a" color="gray" :href="route('practice.enrollments.export', ['year' => $year])">{{ __('scheduling.export_enrollments') }}</x-filament::button>
    </form>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

    <x-filament::section>
        <div class="practice-register-table">
            <table>
                <thead><tr>
                    <th>{{ __('practice.fields.enrolled_on') }}</th>
                    <th>{{ __('practice.fields.student_id') }}</th>
                    <th>{{ __('practice.fields.category') }}</th>
                    <th>{{ __('practice.fields.status') }}</th>
                    <th>{{ __('reports.print_enrollment') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($enrollments as $enrollment)
                        <tr>
                            <td>{{ $enrollment->enrolled_on->format('d.m.Y.') }}</td>
                            <td>{{ $enrollment->student?->full_name ?? '—' }}</td>
                            <td>{{ $enrollment->category }}</td>
                            <td>{{ trans()->has('practice.status.'.$enrollment->status) ? __('practice.status.'.$enrollment->status) : $enrollment->status }}</td>
                            <td><a href="{{ route('practice.enrollments.print', $enrollment->id) }}">{{ __('reports.print_enrollment') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ __('portal.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $enrollments->links() }}
    </x-filament::section>
</x-filament-panels::page>
