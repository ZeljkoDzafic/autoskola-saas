@props(['value' => null, 'count' => null])
@php($rounded = $value === null ? 0 : (int) round($value))
<p {{ $attributes->class('rating') }}>
    <span class="rating-stars" role="img" aria-label="{{ __('directory.rating') }}: {{ $value === null ? '—' : number_format($value, 1, ',', '') }}/5">
        @foreach (range(1, 5) as $i)<span @class(['star', 'is-on' => $i <= $rounded]) aria-hidden="true">★</span>@endforeach
    </span>
    @if ($value !== null && $count !== null)
        <strong>{{ number_format($value, 1, ',', '') }}</strong>
    @endif
    @if ($count !== null)
        <span class="rating-count">{{ $count > 0 ? trans_choice('directory.reviews', $count, ['count' => $count]) : __('directory.no_reviews') }}</span>
    @endif
</p>
