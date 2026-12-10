<x-filament-panels::page>
    <form method="get" class="practice-period">
        <label>{{ __('reports.from') }} <input type="date" name="from" value="{{ $from->toDateString() }}" required></label>
        <label>{{ __('reports.to') }} <input type="date" name="to" value="{{ $to->toDateString() }}" required></label>
        <x-filament::button type="submit">{{ __('reports.apply') }}</x-filament::button>
        <x-filament::button tag="a" color="gray" :href="route('practice.reports.vehicle-costs', ['from' => $from->toDateString(), 'to' => $to->toDateString()])">{{ __('passreport.csv') }}</x-filament::button>
    </form>
    @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
    <x-filament::section>
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('practice.fields.license_plate') }}</th><th>{{ __('fleet.currency') }}</th><th>{{ __('fleet.service.nav') }}</th><th>{{ __('fleet.fuel.nav') }}</th><th>{{ __('fleet.total') }}</th><th>{{ __('fleet.liters') }}</th><th>km</th><th>{{ __('fleet.cost_per_km') }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr><td>{{ $row['plate'] }}</td><td>{{ $row['currency'] }}</td><td>{{ $row['service'] }}</td><td>{{ $row['fuel'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['liters'] }}</td><td>{{ $row['km'] ?? '-' }}</td><td>{{ $row['cost_per_km'] ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="8">{{ __('portal.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
