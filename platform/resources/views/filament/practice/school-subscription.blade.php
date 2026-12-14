<x-filament-panels::page>
    <x-filament::section :heading="$organization->public_name">
        <dl class="practice-overview">
            <div><dt>{{ __('subscription.plan') }}</dt><dd>{{ $organization->subscription_plan ?? '—' }}</dd></div>
            <div><dt>{{ __('practice.fields.status') }}</dt><dd>{{ __('subscription.status.'.$organization->subscription_status) }}</dd></div>
            <div><dt>{{ __('subscription.monthly') }}</dt><dd>{{ $organization->subscription_amount !== null ? $organization->subscription_amount.' '.$organization->subscription_currency : '—' }}</dd></div>
            <div><dt>{{ __('subscription.period_ends') }}</dt><dd>{{ $organization->subscription_period_ends_on?->format('d.m.Y.') ?? '—' }}</dd></div>
        </dl>
    </x-filament::section>
    <x-filament::section :heading="__('plans.effective', ['plan' => $state->plan->code])">
        @if ($state->isDegraded())
            <p role="alert"><x-sign tone="warn">{{ __('plans.degraded', ['plan' => $state->subscribedPlanCode, 'status' => __('plans.state.'.$state->status)]) }}</x-sign></p>
        @endif
        <table class="plan-usage">
            <thead><tr><th scope="col">{{ __('plans.resource') }}</th><th scope="col">{{ __('plans.used') }}</th><th scope="col">{{ __('plans.max') }}</th></tr></thead>
            <tbody>
            @foreach ($usage as $key => $row)
                <tr>
                    <th scope="row">{{ __('plans.limits.'.$key) }}</th>
                    <td>{{ $row['used'] }}</td>
                    <td>{{ $row['max'] ?? __('plans.unlimited') }}
                        @if ($row['max'] !== null && $row['used'] >= $row['max']) <x-sign tone="stop">{{ __('plans.reached') }}</x-sign>
                        @elseif ($row['max'] !== null && $row['used'] >= 0.8 * $row['max']) <x-sign tone="warn">{{ __('plans.near') }}</x-sign> @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p>{{ __('plans.features_title') }}:
            @forelse ($state->plan->features as $feature) {{ __('plans.features.'.$feature) }}@if (! $loop->last), @endif @empty — @endforelse
        </p>
        <p><small>{{ $selfServe ? __('plans.self_serve') : __('plans.manual_change') }}</small></p>
    </x-filament::section>
    <x-filament::section :heading="__('subscription.pay.title')">
        <div data-testid="payment-section">
        @if ($instructions)
            <div data-testid="payment-instructions">
                <p><strong>{{ __('subscription.pay.instructions_title') }}</strong></p>
                <dl class="practice-overview">
                    @foreach ($instructions as $key => $value)
                        <div><dt>{{ __('subscription.instr.'.$key) }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p><small>{{ __('subscription.pay.manual_note') }}</small></p>
            </div>
        @elseif ($pending && $pending->driver !== 'manual')
            <p>{{ __('subscription.pay.card_started') }}</p>
            @if ($cardForm)
                <form method="POST" action="{{ $cardForm['action'] }}" data-testid="card-form">
                    @foreach ($cardForm['fields'] as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <x-filament::button type="submit">{{ __('subscription.pay.continue_card') }}</x-filament::button>
                </form>
            @else
                <x-filament::button wire:click="continuePayment">{{ __('subscription.pay.continue_card') }}</x-filament::button>
            @endif
        @elseif ($driver === null)
            <p data-testid="payment-unavailable">{{ __('subscription.pay.unavailable') }} @if ($contactEmail) {{ $contactEmail }} @endif</p>
        @elseif ($offer === null)
            <p data-testid="payment-no-price">{{ __('subscription.pay.no_price') }} @if ($contactEmail) {{ $contactEmail }} @endif</p>
        @else
            <p>{{ __('subscription.pay.offer', ['plan' => $offer['plan'], 'amount' => number_format($offer['amount_minor'] / 100, 2, ',', '.'), 'currency' => $offer['currency']]) }}</p>
            <x-filament::button wire:click="requestPayment">{{ $driver === 'manual' ? __('subscription.pay.issue_order') : __('subscription.pay.pay_card') }}</x-filament::button>
        @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
