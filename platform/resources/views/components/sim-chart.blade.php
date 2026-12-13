@props(['trend', 'failAt' => 5])
@php
    $count = count($trend);
    $max = max($failAt, collect($trend)->max('points') ?? 0, 1);
    $w = 360; $h = 140; $pad = 24;
    $x = fn (int $i): float => $count <= 1 ? $w / 2 : $pad + $i * (($w - 2 * $pad) / ($count - 1));
    $y = fn (int $p): float => $h - $pad - ($p / $max) * ($h - 2 * $pad);
    $points = collect($trend)->map(fn ($t, $i) => round($x($i), 1).','.round($y($t['points']), 1))->implode(' ');
@endphp
@if ($count > 0)
<svg class="sim-chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="{{ __('simulator.chart.label', ['n' => $count]) }}">
    <line class="axis" x1="{{ $pad }}" y1="{{ $h - $pad }}" x2="{{ $w - $pad }}" y2="{{ $h - $pad }}"/>
    <line class="axis" x1="{{ $pad }}" y1="{{ $pad }}" x2="{{ $pad }}" y2="{{ $h - $pad }}"/>
    <text x="2" y="{{ $pad + 4 }}">{{ $max }}</text><text x="2" y="{{ $h - $pad + 4 }}">0</text>
    <polyline class="line" points="{{ $points }}"/>
    @foreach ($trend as $i => $t)
        @if ($t['passed'])
            <circle class="dot-ok" cx="{{ round($x($i), 1) }}" cy="{{ round($y($t['points']), 1) }}" r="4"><title>{{ $t['at'] }}: {{ $t['points'] }} ({{ __('simulator.passed') }})</title></circle>
        @else
            <rect class="dot-fail" x="{{ round($x($i) - 4, 1) }}" y="{{ round($y($t['points']) - 4, 1) }}" width="8" height="8"><title>{{ $t['at'] }}: {{ $t['points'] }} ({{ __('simulator.failed') }})</title></rect>
        @endif
    @endforeach
</svg>
@endif
