<x-filament-panels::page>
    <p class="smart-note">{{ __('smart.requirements.disclaimer') }}</p>
    <p class="smart-note">{{ __('smart.readiness.disclaimer') }}</p>
    <p class="smart-note">{{ __('simulator.board.disclaimer') }}</p>
    <x-filament::section :heading="__('smart.board.heading')">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('practice.fields.student_id') }}</th><th>{{ __('practice.fields.category') }}</th><th>{{ __('smart.board.conditions') }}</th><th>{{ __('smart.board.theory') }}</th><th>{{ __('simulator.board.simulator') }}</th><th>{{ __('simulator.board.driving') }}</th><th>{{ __('smart.requirements.signoff_short') }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                @php($req = $row['requirements'])
                <tr>
                    <td>{{ $row['student']->full_name }}</td>
                    <td>{{ $row['enrollment']->category }}</td>
                    <td>
                        @if (! $req['configured'])
                            <x-sign tone="neutral">{{ __('smart.board.not_configured') }}</x-sign>
                        @else
                            <x-sign :tone="$req['ready'] ? 'ok' : 'warn'">{{ $req['ready'] ? __('smart.board.met') : __('smart.board.not_met') }}</x-sign>
                            <ul class="smart-conditions">
                                @foreach ($req['conditions'] as $c)
                                    <li><x-sign :tone="$c['met'] ? 'ok' : 'warn'">{{ __('smart.requirements.cond.'.$c['key']) }}: {{ $c['key'] === 'signoff' ? ($c['met'] ? __('smart.board.signed') : __('smart.board.unsigned')) : $c['current'].' / '.$c['required'] }}</x-sign></li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td>@if ($row['readiness'] === null)-@else<x-sign :tone="['ready' => 'ok', 'almost' => 'info', 'practice' => 'warn', 'insufficient' => 'neutral'][$row['readiness']]">{{ __('smart.readiness.level.'.$row['readiness']) }}</x-sign>@endif</td>
                    <td>
                        @if ($row['sim']['sessions'] === 0)-@else
                            {{ __('simulator.board.sim_line', ['sessions' => $row['sim']['sessions'], 'rate' => $row['sim']['recent_pass_rate'] ?? '-']) }}
                            @if ($row['sim']['top_violation'])<br><small>{{ __('simulator.board.top') }}: {{ __('simulator.violation.'.$row['sim']['top_violation']) }}</small>@endif
                        @endif
                    </td>
                    <td>
                        @if ($row['driving']['sessions'] === 0)-@else
                            {{ __('simulator.board.driving_line', ['sessions' => $row['driving']['sessions'], 'avg' => $row['driving']['average'] ?? '-']) }}
                            @if ($row['driving']['unsigned'] > 0)<br><small>{{ __('simulator.board.unsigned', ['n' => $row['driving']['unsigned']]) }}</small>@endif
                        @endif
                    </td>
                    <td><button type="button" class="fi-btn" wire:click="toggleSignOff('{{ $row['enrollment']->id }}')">{{ $row['enrollment']->requirements_signed_off_at ? __('smart.board.revoke') : __('smart.board.sign') }}</button></td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('portal.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
