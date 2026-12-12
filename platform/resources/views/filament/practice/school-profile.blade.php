<x-filament-panels::page>
    <x-filament::section :heading="$school->public_name">
        @if ($school->verified_at)<p><span class="badge-verified">✓ {{ __('hybrid.verified') }}</span></p>@endif
        <dl class="practice-overview">
            <div><dt>{{ __('directory.city') }}</dt><dd>{{ $school->city ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.about') }}</dt><dd>{{ $school->description ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.phone') }}</dt><dd>{{ $school->contact_phone ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.email') }}</dt><dd>{{ $school->contact_email ?? '—' }}</dd></div>
            <div><dt>{{ __('hybrid.hours') }}</dt><dd>{{ $school->opening_hours ?? '—' }}</dd></div>
            <div><dt>{{ __('directory.latitude') }} / {{ __('directory.longitude') }}</dt><dd>{{ $school->latitude !== null ? $school->latitude.' / '.$school->longitude : '—' }}</dd></div>
        </dl>
        <p><small>{{ __('hybrid.profile.help') }}</small></p>
    </x-filament::section>
    <x-filament::section :heading="__('gallery.title')">
        @forelse ($gallery as $photo)
            @if ($loop->first)<ul class="gallery-grid">@endif
                <li><figure>
                    <img src="{{ route('schools.gallery.image', [$school->id, $photo->id]) }}" width="{{ $photo->width }}" height="{{ $photo->height }}" loading="lazy" alt="{{ $photo->caption ?? __('gallery.alt', ['name' => $school->public_name]) }}">
                    @if ($photo->caption)<figcaption>{{ $photo->caption }}</figcaption>@endif
                    <button type="button" class="fi-btn" wire:click="removeImage('{{ $photo->id }}')" wire:confirm="{{ __('gallery.delete') }}?">{{ __('gallery.delete') }}</button>
                </figure></li>
            @if ($loop->last)</ul>@endif
        @empty
            <p>{{ __('gallery.empty') }}</p>
        @endforelse
        <p><small>{{ __('gallery.help', ['max' => \App\Domain\Directory\SchoolGallery::MAX_IMAGES]) }}</small></p>
    </x-filament::section>
</x-filament-panels::page>
