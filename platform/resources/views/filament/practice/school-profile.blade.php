<x-filament-panels::page>
    <x-filament::section :heading="$school->public_name">
        @if ($school->verified_at)<p><span class="badge-verified">✓ {{ __('hybrid.verified') }}</span></p>@endif
        <dl class="practice-overview">
            <div><dt>{{ __('directory.city') }}</dt><dd>{{ $school->city ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.about') }}</dt><dd>{{ $school->description ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.phone') }}</dt><dd>{{ $school->contact_phone ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.email') }}</dt><dd>{{ $school->contact_email ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.hours') }}</dt><dd>{{ $school->opening_hours ?? '—' }}</dd></div>
        </dl>
        <p><small>{{ __('hybrid.profile.help') }}</small></p>
    </x-filament::section>
</x-filament-panels::page>
