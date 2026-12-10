<x-layouts.app :title="__('payonline.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('payonline.title') }}</h1>
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        @unless ($online) <p class="portal-empty">{{ __('payonline.unavailable') }}</p> @endunless
        <div class="portal-grid">
            @forelse ($rows as $row)
                @php($invoice = $row['invoice'])
                <section class="feature-card">
                    <h2>{{ $invoice->invoice_number }}</h2>
                    <p><x-sign :status="$invoice->invoice_status->value">{{ __('payonline.invoice.'.$invoice->invoice_status->value) }}</x-sign></p>
                    <dl class="practice-overview">
                        <div><dt>{{ __('practice.fields.amount') }}</dt><dd>{{ number_format((float) $invoice->amount, 2, ',', '.') }} {{ $invoice->currency }}</dd></div>
                        <div><dt>{{ __('payonline.paid') }}</dt><dd>{{ number_format((float) $row['paid'], 2, ',', '.') }}</dd></div>
                        <div><dt>{{ __('payonline.remaining') }}</dt><dd>{{ number_format((float) $row['remaining'], 2, ',', '.') }}</dd></div>
                    </dl>
                    @if ($row['installments'] !== [])
                        <ul class="portal-lines">
                            @foreach ($row['installments'] as $part)
                                <li><span>{{ $part['position'] }}. · {{ $part['due_on']->format('d.m.Y.') }} · {{ number_format((float) $part['amount'], 2, ',', '.') }}</span><x-sign :status="$part['status']">{{ __('payonline.installment.'.$part['status']) }}</x-sign></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($online && in_array($invoice->invoice_status->value, ['issued', 'overdue'], true) && bccomp($row['remaining'], '0', 2) > 0 && $invoice->currency)
                        <form method="post" action="{{ route('student.invoices.pay', $invoice->id) }}">
                            @csrf
                            @if ($row['installments'] !== [])
                                <label><input type="checkbox" name="installment" value="1" checked> {{ __('payonline.next_installment') }}</label>
                            @endif
                            <button class="button button-accent" type="submit">{{ __('payonline.pay') }}</button>
                        </form>
                    @endif
                </section>
            @empty
                <p class="portal-empty">{{ __('payonline.none') }}</p>
            @endforelse
        </div>
    </main>
</x-layouts.app>
