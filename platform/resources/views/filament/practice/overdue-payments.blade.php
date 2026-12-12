<x-filament-panels::page>
    <p class="smart-note">{{ __('smart.overdue.note') }}</p>
    <x-filament::section :heading="__('smart.overdue.heading')">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('practice.fields.student_id') }}</th><th>{{ __('smart.overdue.outstanding') }}</th><th>{{ __('smart.overdue.items') }}</th><th>{{ __('smart.overdue.oldest') }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>@foreach ($row['totals'] as $currency => $total){{ number_format((float) $total, 2, ',', '.') }} {{ $currency }}@if (! $loop->last) · @endif @endforeach</td>
                    <td>{{ $row['items'] }}</td>
                    <td><x-sign tone="{{ $row['oldest_days'] > 30 ? 'stop' : 'warn' }}">{{ $row['oldest_days'] }} {{ __('smart.dashboard.days') }}</x-sign></td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('smart.overdue.none') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
