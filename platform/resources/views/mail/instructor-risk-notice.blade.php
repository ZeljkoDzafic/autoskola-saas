{{ __('wave4.risk.mail_intro', ['name' => $instructorName]) }}

@foreach ($students as $student)
- {{ $student['name'] }}: {{ __('wave4.risk.reason.'.$student['reason']) }}
@endforeach

{{ __('wave4.risk.mail_footer') }}{{ $signature }}
