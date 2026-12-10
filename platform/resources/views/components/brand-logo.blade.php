@props(['label' => true])
<span {{ $attributes->class('brand-logo') }}>
    <svg class="brand-mark" viewBox="0 0 64 64" width="32" height="32" aria-hidden="true" focusable="false">
        <rect width="64" height="64" rx="15" fill="#1C1917"/>
        <circle cx="32" cy="32" r="17" fill="none" stroke="#F59E0B" stroke-width="5"/>
        <circle cx="32" cy="32" r="5.5" fill="#F59E0B"/>
        <path d="M15 32h11.5M37.5 32H49M32 37.5V49" fill="none" stroke="#F59E0B" stroke-width="4.5" stroke-linecap="round"/>
    </svg>
    @if ($label)<span class="brand-word">Auto<span>škola</span></span>@endif
</span>
