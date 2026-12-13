<x-filament-panels::page>
    <form method="get" class="learning-report-filter">
        <label for="course">{{ __('learning.report.course') }}</label>
        <select id="course" name="course" onchange="this.form.submit()">
            <option value="">{{ __('learning.report.all_courses') }}</option>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected($selected === $course->id)>{{ $course->title }} ({{ $course->category }})</option>
            @endforeach
        </select>
        <a class="fi-link" href="{{ route('practice.learning.report', array_filter(['course' => $selected])) }}">{{ __('learning.report.export') }}</a>
    </form>
    <p>{{ __('learning.report.note') }}</p>
    @if ($rows === [])
        <p>{{ __('learning.report.empty') }}</p>
    @else
        <div class="learning-report-wrap">
            <table class="learning-report">
                <thead>
                    <tr>
                        <th>{{ __('learning.report.student') }}</th><th>{{ __('learning.report.course') }}</th><th>{{ __('learning.report.percent') }}</th>
                        <th>{{ __('learning.report.read') }}</th><th>{{ __('learning.report.quiz_passed') }}</th><th>{{ __('learning.report.last_activity') }}</th>
                        <th>{{ __('learning.report.assigned') }}</th><th>{{ __('learning.report.overdue') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['student']->full_name }}</td>
                            <td>{{ $row['course']->title }}</td>
                            <td><progress max="100" value="{{ $row['percent'] }}"></progress> {{ $row['percent'] }} %</td>
                            <td>{{ $row['read'] }} / {{ $row['total'] }}</td>
                            <td>{{ $row['quiz_passed'] }}</td>
                            <td>{{ $row['last_activity']?->format('d.m.Y.') ?? '—' }}</td>
                            <td>{{ $row['assigned_done'] }} / {{ $row['assigned'] }}</td>
                            <td>{{ $row['overdue'] > 0 ? '⚠ '.$row['overdue'] : '0' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament-panels::page>
