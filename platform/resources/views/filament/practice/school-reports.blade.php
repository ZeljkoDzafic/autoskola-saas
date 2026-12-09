<x-filament-panels::page>
    <form method="get" class="practice-period">
        <label>{{ __('reports.from') }} <input type="date" name="from" value="{{ $from->toDateString() }}" required></label>
        <label>{{ __('reports.to') }} <input type="date" name="to" value="{{ $to->toDateString() }}" required></label>
        <x-filament::button type="submit">{{ __('reports.apply') }}</x-filament::button>
    </form>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

    @if ($metrics !== [])
        <dl class="practice-overview">
            @foreach ($metrics as $key => $value)
                <div><dt>{{ __('reports.'.$key) }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
    @endif

    @if ($payments !== null)
        <x-filament::section :heading="__('billing.confirmed')">
            <dl class="practice-overview">
                @forelse ($payments as $payment)
                    <div><dt>{{ $payment->currency ?? __('reports.unknown_currency') }}</dt><dd>{{ $payment->total }}</dd></div>
                @empty
                    <p>{{ __('portal.empty') }}</p>
                @endforelse
            </dl>
        </x-filament::section>
    @endif
</x-filament-panels::page>
