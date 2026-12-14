@props(['keys' => ['terms', 'privacy', 'cookies', 'dpa', 'imprint', 'request']])
@foreach($keys as $key)<a href="{{ \App\Support\Legal\LegalPages::url($key) }}" data-legal-link="{{ $key }}">{{ __('legal.nav.'.$key) }}</a>@endforeach
