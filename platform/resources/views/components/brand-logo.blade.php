@props(['label' => true])
<span {{ $attributes->class('brand-logo') }}>
    <svg class="brand-mark" viewBox="0 0 64 64" width="34" height="34" aria-hidden="true" focusable="false">
        <rect width="64" height="64" rx="14" fill="#FFC400"/>
        <path d="M10 60 54 60 35.5 6 28.5 6Z" fill="#1A1C20"/>
        <path d="M29.6 49H34.4L35 57H29ZM30.6 33H33.4L33.9 40H30.1ZM31.3 20H32.7L33 25H31Z" fill="#FFC400"/>
    </svg>
    @if ($label)<span class="brand-word">Vozačka</span>@endif
</span>
