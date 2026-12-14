<x-filament-panels::page>
    <x-filament::section :heading="__('subscription.pay.admin.title')">
        @forelse ($payments as $payment)
            <article class="operations-form" data-testid="payment-row">
                <strong>{{ $payment->public_name }} · {{ __('subscription.pay.admin.reference') }} {{ $payment->reference_number }}</strong>
                <span>{{ __('subscription.pay.admin.amount') }}: {{ number_format($payment->amount_minor / 100, 2, ',', '.') }} {{ trim($payment->currency) }}
                    · {{ __('subscription.pay.admin.driver') }}: {{ $payment->driver }}
                    · {{ __('subscription.pay.admin.status') }}: {{ __('subscription.pay.status.'.$payment->status) }}
                    @if ($payment->due_on) · {{ __('subscription.pay.admin.due') }}: {{ \Illuminate\Support\Carbon::parse($payment->due_on)->format('d.m.Y.') }} @endif
                    @if ($payment->paid_at) · {{ __('subscription.pay.admin.paid') }}: {{ \Illuminate\Support\Carbon::parse($payment->paid_at)->format('d.m.Y. H:i') }} @endif
                </span>
                @if ($payment->driver === 'manual' && in_array($payment->status, ['pending', 'cancelled'], true))
                    <label>{{ __('subscription.pay.admin.note') }}
                        <input type="text" maxlength="500" wire:model="notes.{{ $payment->id }}">
                    </label>
                    <x-filament::button color="success" wire:click="markPaid('{{ $payment->id }}')" wire:confirm="{{ __('subscription.pay.admin.confirm') }}">
                        {{ __('subscription.pay.admin.mark') }}
                    </x-filament::button>
                @endif
            </article>
        @empty
            <p>{{ __('subscription.pay.admin.empty') }}</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
