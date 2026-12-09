@use('Illuminate\Support\Carbon')

<x-filament-panels::page>
    @if ($errors->any())
        <p role="alert">{{ $errors->first() }}</p>
    @endif

    <x-filament::section :heading="__('operations.health')">
        <dl class="operations-grid">
            @foreach ($health as $name => $available)
                <div><dt>{{ $name }}</dt><dd>{{ __('operations.'.($available ? 'online' : 'unavailable')) }}</dd></div>
            @endforeach
        </dl>
        <a href="{{ url(config('horizon.path', 'horizon')) }}">{{ __('operations.queue') }}</a>
    </x-filament::section>

    <x-filament::section :heading="__('onboarding.new_school')" collapsible collapsed>
        <form method="post" action="{{ route('platform.operations.onboard') }}" class="operations-form">
            @csrf
            <label>{{ __('onboarding.legal_name') }} <input type="text" name="legal_name" maxlength="150" required></label>
            <label>{{ __('practice.fields.public_name') }} <input type="text" name="public_name" maxlength="150" required></label>
            <label>{{ __('practice.fields.country_code') }}
                <select name="country_code">
                    @foreach (['BA', 'RS', 'HR', 'ME', 'MK', 'SI'] as $country)
                        <option value="{{ $country }}">{{ $country }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('onboarding.owner_email') }} <input type="email" name="email" maxlength="254" required></label>
            <button type="submit" class="fi-btn fi-color-primary">{{ __('onboarding.create') }}</button>
        </form>
    </x-filament::section>

    <form method="get" class="operations-form">
        <label for="operations-school">{{ __('reports.school') }}</label>
        <select name="school" id="operations-school" required>
            <option value="">—</option>
            @foreach ($schools as $school)
                <option value="{{ $school->id }}" @selected($selected?->id === $school->id)>{{ $school->public_name }}</option>
            @endforeach
        </select>
        <button type="submit" class="fi-btn fi-color-primary">{{ __('reports.apply') }}</button>
    </form>

    @if ($selected)
        <x-filament::section :heading="$selected->public_name">
            <dl class="operations-grid">
                @foreach ($work as $name => $count)
                    <div><dt>{{ __('operations.metrics.'.$name) }}</dt><dd>{{ $count }}</dd></div>
                @endforeach
            </dl>
        </x-filament::section>

        <x-filament::section :heading="__('operations.instructor_activity')">
            <div class="operations-table"><table>
                <thead><tr>
                    <th>{{ __('practice.fields.display_name') }}</th>
                    <th>{{ __('reports.completed_lessons') }}</th>
                    <th>{{ __('operations.missed') }}</th>
                    <th>{{ __('operations.last_completed') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($instructors as $instructor)
                        <tr>
                            <td>{{ $instructor->display_name }}</td>
                            <td>{{ $instructor->completed }}</td>
                            <td>{{ $instructor->missed }}</td>
                            <td>{{ $instructor->last_completed ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('portal.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </x-filament::section>

        <x-filament::section :heading="__('operations.licenses')">
            <form method="post" action="{{ route('platform.operations.issue') }}" class="operations-form">
                @csrf
                <input type="hidden" name="organization_id" value="{{ $selected->id }}">
                <label>{{ __('training.name') }} <input type="text" name="label" maxlength="100" required></label>
                <label>{{ __('operations.days') }} <input type="number" name="days" min="1" max="3650" value="30" required></label>
                <button type="submit" class="fi-btn fi-color-primary">{{ __('operations.issue') }}</button>
            </form>
            <div class="operations-table"><table>
                <thead><tr>
                    <th>{{ __('training.name') }}</th><th>{{ __('practice.fields.status') }}</th>
                    <th>{{ __('operations.expires') }}</th><th>{{ __('operations.last_check') }}</th>
                    <th>{{ __('operations.version') }}</th><th>{{ __('operations.last_denial') }}</th><th></th>
                </tr></thead>
                <tbody>
                    @foreach ($licenses as $license)
                        @php($expired = Carbon::parse($license->expires_at)->isPast())
                        <tr>
                            <td>{{ $license->label }}</td>
                            <td>{{ __('operations.'.($license->revoked_at ? 'revoked' : ($expired ? 'expired' : ($license->last_checked_at ? 'activated' : 'issued')))) }}</td>
                            <td>{{ $license->expires_at }}</td><td>{{ $license->last_checked_at ?? '—' }}</td>
                            <td>{{ $license->client_version ?? '—' }}</td>
                            <td>
                                @if ($license->last_denial_code)
                                    {{ __('operations.'.$license->last_denial_code) }} · {{ $license->last_denied_at }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @unless ($license->revoked_at || $expired)
                                    <form method="post" action="{{ route('platform.operations.revoke', ['organization' => $selected->id, 'license' => $license->id]) }}">
                                        @csrf
                                        <button type="submit">{{ __('operations.revoke') }}</button>
                                    </form>
                                    <form method="post" action="{{ route('platform.operations.rotate', ['organization' => $selected->id, 'license' => $license->id]) }}">
                                        @csrf
                                        <button type="submit">{{ __('operations.rotate') }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </x-filament::section>

        <x-filament::section :heading="__('operations.messages')">
            <form method="post" action="{{ route('platform.operations.publish') }}" class="operations-form">
                @csrf
                <input type="hidden" name="organization_id" value="{{ $selected->id }}">
                <label>{{ __('operations.type') }}
                    <select name="kind">
                        <option value="service">{{ __('operations.kind.service') }}</option>
                        <option value="promotion">{{ __('operations.kind.promotion') }}</option>
                    </select>
                </label>
                <label>{{ __('training.name') }} <input type="text" name="title" maxlength="120" required></label>
                <label>{{ __('operations.days') }} <input type="number" name="duration" min="1" max="365" value="7" required></label>
                <label class="operations-full">{{ __('operations.body') }} <textarea name="body" maxlength="2000" rows="3" required></textarea></label>
                <button type="submit" class="fi-btn fi-color-primary">{{ __('operations.publish') }}</button>
            </form>
            <ul class="operations-messages">
                @foreach ($messages as $message)
                    <li>
                        <strong>{{ $message->title }}</strong> · {{ __('operations.kind.'.$message->kind) }} · {{ __('readiness.read_count') }}: {{ $message->read_count }}
                        @if ($message->withdrawn_at)
                            · {{ __('operations.withdrawn') }}
                        @elseif ($message->expires_at && Carbon::parse($message->expires_at)->isPast())
                            · {{ __('operations.expired') }}
                        @else
                            <form method="post" action="{{ route('platform.operations.withdraw', ['organization' => $selected->id, 'announcement' => $message->id]) }}">
                                @csrf
                                <button type="submit">{{ __('operations.withdraw') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
