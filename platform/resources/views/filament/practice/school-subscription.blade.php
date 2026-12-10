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
</x-filament-panels::page>
