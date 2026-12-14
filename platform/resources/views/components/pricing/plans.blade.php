{{-- Zajednička komponenta cjenovnika (isti obrazac u svim proizvodima). Podaci: PricingCatalog. --}}
@php
    $check = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>';
@endphp
<div class="pr-grid" data-pricing>
    @foreach ($plans as $plan)
        @php
            $shown = $plan['prices'][$currency] ?? null;
            $primary = $shown !== null ? $currency : collect($plan['prices'])->filter(fn ($p) => $p !== null)->keys()->first();
        @endphp
        <article @class(['pr-card', 'pr-card-featured' => $plan['featured']]) data-plan="{{ $plan['key'] }}" aria-labelledby="plan-{{ $plan['key'] }}">
            @if ($plan['featured'])
                <span class="pr-badge">{{ __('pricing.recommended') }}</span>
            @elseif ($plan['trial_days'])
                <span class="pr-badge pr-badge-trial">{{ __('pricing.trial_badge', ['days' => $plan['trial_days']]) }}</span>
            @endif
            <h3 id="plan-{{ $plan['key'] }}">{{ $name($plan['plan_code']) }}</h3>
            @if ($plan['example'])
                <p class="pr-example">{{ __('pricing.example_note') }}</p>
            @endif
            <p class="pr-price" data-price>
                @if ($primary !== null)
                    <span class="pr-amount">{{ number_format($plan['prices'][$primary], 0, ',', '.') }}</span>
                    <span class="pr-cur">{{ config("pricing.currencies.{$primary}.label") }}</span>
                    <span class="pr-per">{{ __('pricing.per_'.config('pricing.period', 'month')) }}</span>
                @else
                    <span class="pr-onrequest" data-on-request>{{ __('pricing.on_request') }}</span>
                @endif
            </p>
            @if ($primary !== null)
                @php $others = collect($plan['prices'])->except($primary)->filter(fn ($p) => $p !== null); @endphp
                @if ($others->isNotEmpty())
                    <p class="pr-alt">{{ $others->map(fn ($p, $c) => $money($c, $p))->implode(' · ') }}</p>
                @endif
            @endif
            <p class="pr-incl">{{ __('pricing.included_title') }}</p>
            <ul class="pr-list">
                @foreach ($plan['limits'] as $limit)
                    <li>{!! $check !!}<span>{{ $limitLine($limit) }}</span></li>
                @endforeach
                @foreach ($plan['features'] as $feature)
                    <li>{!! $check !!}<span>{{ __('pricing.feature.'.$feature) }}</span></li>
                @endforeach
                @if ($primary !== null && ($plan['extra_location'][$primary] ?? null) !== null)
                    <li>{!! $check !!}<span>{{ __('pricing.extra_location', ['price' => $money($primary, $plan['extra_location'][$primary])]) }}</span></li>
                @endif
                @if ($plan['trial_days'])
                    <li>{!! $check !!}<span>{{ __('pricing.trial_note', ['days' => $plan['trial_days']]) }}</span></li>
                @endif
            </ul>
            <div class="pr-cta">
                @if ($primary !== null)
                    <a class="button button-accent" href="{{ route((string) config('pricing.cta_route')) }}">{{ __('pricing.cta_start') }}</a>
                @elseif ($contactEmail)
                    <a class="button button-outline" href="mailto:{{ $contactEmail }}?subject={{ rawurlencode($name($plan['plan_code'])) }}">{{ __('pricing.cta_contact') }}</a>
                @endif
            </div>
        </article>
    @endforeach
</div>
