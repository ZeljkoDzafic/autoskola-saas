@props(['status' => 'neutral', 'tone' => null])
@php
    // Oblik znaka nosi značenje i bez boje: krug = potvrđeno/zakazano, trougao = pažnja/čeka, osmougao = zaustavljeno/otkazano.
    $tone ??= match ((string) $status) {
        'completed', 'passed', 'present', 'approved', 'active', 'paid', 'accepted', 'confirmed', 'ok', 'success' => 'ok',
        'scheduled', 'in_progress', 'info', 'issued', 'booked' => 'info',
        'pending', 'pending_approval', 'waitlist', 'excused', 'warning', 'overdue', 'partial', 'expiring', 'draft' => 'warn',
        'cancelled', 'canceled', 'failed', 'no_show', 'absent', 'rejected', 'stop', 'danger', 'suspended', 'void', 'retired' => 'stop',
        default => 'neutral',
    };
@endphp
<span {{ $attributes->class(['sign', 'sign-'.$tone]) }} data-tone="{{ $tone }}">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        @switch ($tone)
            @case('ok')<circle class="shape" cx="12" cy="12" r="11"/><path class="glyph" d="M6.8 12.4 10.4 16 17.4 8.4"/>@break
            @case('info')<circle class="shape" cx="12" cy="12" r="11"/><path class="glyph" d="M6.5 12h10.5M13 7.8 17.2 12 13 16.2"/>@break
            @case('warn')<path class="shape" d="M12 2.4 22.6 21H1.4Z"/><path class="glyph" d="M12 9.2v5.4M12 17.6v.1"/>@break
            @case('stop')<path class="shape" d="M8 1.4h8L22.6 8v8L16 22.6H8L1.4 16V8Z"/><path class="glyph" d="M8.2 8.2l7.6 7.6M15.8 8.2l-7.6 7.6"/>@break
            @default<circle class="shape" cx="12" cy="12" r="10.4"/><path class="glyph" d="M8 12h8"/>
        @endswitch
    </svg>
    <span class="sign-text">{{ $slot }}</span>
</span>
