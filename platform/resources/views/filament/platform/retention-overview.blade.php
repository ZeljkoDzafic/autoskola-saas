<x-filament-panels::page>
    <p role="note"><x-sign tone="warn">{{ __('retention.note') }}</x-sign></p>
    <x-filament::section :heading="__('retention.classes')">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('retention.class') }}</th><th>{{ __('retention.months') }}</th><th>{{ __('retention.legal') }}</th></tr></thead>
            <tbody>@foreach ($report['classes'] as $key => $class)
                <tr><td>{{ __('retention.names.'.$key) }}</td><td>{{ $class['months'] }}</td><td>{{ __('retention.legal_status.'.$class['legal']) }}</td></tr>
            @endforeach</tbody>
        </table></div>
    </x-filament::section>
    <x-filament::section :heading="__('retention.candidates')">
        <p>{{ __('retention.names.account_requests') }}: <strong>{{ $report['global']['account_requests'] }}</strong></p>
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('retention.school') }}</th>@foreach (['message_log', 'messaging_link_codes', 'guardian_links', 'inactive_students'] as $key)<th>{{ __('retention.names.'.$key) }}</th>@endforeach</tr></thead>
            <tbody>@forelse ($report['schools'] as $school)
                <tr><td>{{ $school['name'] }}</td>@foreach ($school['counts'] as $count)<td>{{ $count }}</td>@endforeach</tr>
            @empty <tr><td colspan="5">{{ __('portal.empty') }}</td></tr> @endforelse</tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
