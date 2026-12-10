@props(['stages' => []])
@php
    // $stages: lista [label, state] gdje je state done|current|todo.
    $count = max(1, count($stages));
    $doneCount = collect($stages)->where(1, 'done')->count();
    $currentIndex = collect($stages)->search(fn ($s) => $s[1] === 'current');
    $progress = $count > 1 ? min(1, (($currentIndex !== false ? $currentIndex : $doneCount)) / ($count - 1)) : 0;
@endphp
<ol {{ $attributes->class('road-progress') }} style="--stages: {{ $count }}; --done: {{ round($progress, 3) }}">
    @foreach ($stages as [$label, $state])
        <li class="road-stage is-{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <x-sign :tone="$state === 'done' ? 'ok' : ($state === 'current' ? 'info' : 'neutral')">{{ $label }}</x-sign>
            <span aria-hidden="true">{{ $label }}</span>
        </li>
    @endforeach
</ol>
