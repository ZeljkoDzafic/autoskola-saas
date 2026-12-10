@props(['value' => 0, 'max' => 100, 'label' => '', 'unit' => '', 'caption' => ''])
@php
    $share = $max > 0 ? min(1, max(0, $value / $max)) : 0;
    $angle = -90 + 180 * $share;
@endphp
<div {{ $attributes->class('gauge') }} role="img" aria-label="{{ $label }}: {{ $value }} / {{ $max }} {{ $unit }}">
    <svg viewBox="0 0 120 70" aria-hidden="true" focusable="false">
        <path class="track" d="M10 60A50 50 0 0 1 110 60" pathLength="100"/>
        <path class="fill" d="M10 60A50 50 0 0 1 110 60" pathLength="100" stroke-dasharray="{{ round($share * 100, 2) }} 100"/>
        <g class="ticks">@foreach (range(0, 10) as $i)@php($a = deg2rad(180 + 18 * $i))<line x1="{{ round(60 + 40 * cos($a), 2) }}" y1="{{ round(60 + 40 * sin($a), 2) }}" x2="{{ round(60 + 44 * cos($a), 2) }}" y2="{{ round(60 + 44 * sin($a), 2) }}"/>@endforeach</g>
        <line class="needle" x1="60" y1="60" x2="60" y2="22" transform="rotate({{ round($angle, 1) }} 60 60)"/>
        <circle class="hub" cx="60" cy="60" r="4"/>
    </svg>
    <div class="gauge-readout"><strong>{{ $caption !== '' ? $caption : $value }}</strong><span>{{ $unit }}</span></div>
</div>
