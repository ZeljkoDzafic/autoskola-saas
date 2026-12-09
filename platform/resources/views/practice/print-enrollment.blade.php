<x-layouts.app :title="__('reports.print_enrollment')">
    <main class="shell portal-content print-enrollment">
        <nav class="portal-header"><a href="{{ route('filament.practice.resources.enrollments.index') }}">{{ __('reports.enrolments') }}</a></nav>
        <p>{{ __('reports.internal_document') }}</p>
        <h1>{{ __('reports.print_enrollment') }}</h1>
        <dl>
            <dt>{{ __('reports.school') }}</dt><dd>{{ $organization->legal_name }}</dd>
            <dt>{{ __('practice.fields.student_id') }}</dt><dd>{{ $record->student?->full_name ?? '—' }}</dd>
            <dt>{{ __('practice.fields.enrolled_on') }}</dt><dd>{{ $record->enrolled_on->format('d.m.Y.') }}</dd>
            <dt>{{ __('practice.fields.category') }}</dt><dd>{{ $record->category }}</dd>
            <dt>{{ __('practice.fields.status') }}</dt><dd>{{ trans()->has('practice.status.'.$record->status) ? __('practice.status.'.$record->status) : $record->status }}</dd>
        </dl>
    </main>
</x-layouts.app>
