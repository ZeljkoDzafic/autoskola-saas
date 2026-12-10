<x-filament-panels::page>
    <form method="get" class="practice-period">
        <label>{{ __('reports.from') }} <input type="date" name="from" value="{{ $from->toDateString() }}" required></label>
        <label>{{ __('reports.to') }} <input type="date" name="to" value="{{ $to->toDateString() }}" required></label>
        <x-filament::button type="submit">{{ __('reports.apply') }}</x-filament::button>
        <x-filament::button tag="a" color="gray" :href="route('practice.reports.pass-rate', ['from' => $from->toDateString(), 'to' => $to->toDateString()])">{{ __('passreport.csv') }}</x-filament::button>
    </form>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

    <dl class="practice-overview">
        <div><dt>{{ __('passreport.passed') }}</dt><dd>{{ $report['total']['passed'] }}</dd></div>
        <div><dt>{{ __('passreport.failed') }}</dt><dd>{{ $report['total']['failed'] }}</dd></div>
        <div><dt>{{ __('passreport.rate') }}</dt><dd>{{ $report['total']['rate'] === null ? '-' : $report['total']['rate'].'%' }}</dd></div>
        <div><dt>{{ __('passreport.exams') }} / {{ __('passreport.lessons') }} / {{ __('passreport.theory') }} ({{ __('passreport.no_shows') }})</dt><dd>{{ $report['no_shows']['exams'] }} / {{ $report['no_shows']['lessons'] }} / {{ $report['no_shows']['theory'] }}</dd></div>
    </dl>

    @foreach (['by_type' => 'by_type', 'by_category' => 'by_category', 'by_instructor' => 'by_instructor', 'trend' => 'trend'] as $key => $title)
        <x-filament::section :heading="__('passreport.'.$title)">
            <div class="practice-register-table"><table>
                <thead><tr><th>{{ __('passreport.group') }}</th>@if ($key === 'by_instructor')<th>{{ __('passreport.label') }}</th>@endif<th>{{ __('passreport.passed') }}</th><th>{{ __('passreport.failed') }}</th><th>{{ __('passreport.rate') }}</th></tr></thead>
                <tbody>
                @forelse ($report[$key] as $row)
                    <tr><td>{{ $key === 'by_type' ? __('portal.exam_type.'.$row['key']) : $row['key'] }}</td>@if ($key === 'by_instructor')<td>{{ $row['label'] }}</td>@endif<td>{{ $row['passed'] }}</td><td>{{ $row['failed'] }}</td><td>{{ $row['rate'] === null ? '-' : $row['rate'].'%' }}</td></tr>
                @empty
                    <tr><td colspan="5">{{ __('portal.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
