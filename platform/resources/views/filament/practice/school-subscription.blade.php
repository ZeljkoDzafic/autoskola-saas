<x-filament-panels::page>
    <x-filament::section :heading="$organization->public_name">
        <dl class="practice-overview">
            <div><dt>{{ __('subscription.plan') }}</dt><dd>{{ $organization->subscription_plan ?? '—' }}</dd></div>
            <div><dt>{{ __('practice.fields.status') }}</dt><dd>{{ __('subscription.status.'.$organization->subscription_status) }}</dd></div>
            <div><dt>{{ __('subscription.monthly') }}</dt><dd>{{ $organization->subscription_amount !== null ? $organization->subscription_amount.' '.$organization->subscription_currency : '—' }}</dd></div>
            <div><dt>{{ __('subscription.period_ends') }}</dt><dd>{{ $organization->subscription_period_ends_on?->format('d.m.Y.') ?? '—' }}</dd></div>
        </dl>
    </x-filament::section>
</x-filament-panels::page>
