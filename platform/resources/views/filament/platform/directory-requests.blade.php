<x-filament-panels::page>
    @if (session('status'))<p role="status">{{ __('profile.admin.done') }}</p>@endif
    @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif

    <x-filament::section :heading="__('profile.admin.claims')">
        <p>{{ __('profile.admin.claims_help') }}</p>
        @forelse ($claims as $claim)
            <article class="operations-form">
                <strong>{{ $claim->profile_name }} · {{ $claim->city }}</strong>
                <span>{{ $claim->contact_name }} · {{ $claim->contact_email }}@if ($claim->contact_phone) · {{ $claim->contact_phone }}@endif</span>
                <span>{{ __('profile.admin.public_contact') }}: {{ $claim->public_phone ?? '—' }} · {{ $claim->public_email ?? '—' }}</span>
                <p>{{ $claim->proof }}</p>
                <form method="post" action="{{ route('platform.directory.claim.approve', $claim->id) }}" class="operations-form">
                    @csrf
                    <label>{{ __('profile.admin.organization') }}
                        <select name="organization_id" required>
                            <option value="">—</option>
                            @foreach ($schools as $school)<option value="{{ $school->id }}">{{ $school->public_name }}</option>@endforeach
                        </select>
                    </label>
                    <button type="submit" class="fi-btn fi-color-primary">{{ __('profile.admin.approve') }}</button>
                </form>
                <form method="post" action="{{ route('platform.directory.claim.reject', $claim->id) }}">@csrf<button type="submit" class="fi-btn">{{ __('profile.admin.reject') }}</button></form>
            </article>
        @empty
            <p>{{ __('profile.admin.none') }}</p>
        @endforelse
    </x-filament::section>

    <x-filament::section :heading="__('profile.admin.changes')">
        @forelse ($changes as $change)
            <article class="operations-form">
                <strong>{{ $change->profile_name }} · {{ $change->city }} · {{ __('profile.kind_'.$change->kind) }}</strong>
                <span>{{ $change->contact_email ?? '—' }}</span>
                <p>{{ $change->message }}</p>
                <form method="post" action="{{ route('platform.directory.change.done', $change->id) }}">@csrf<button type="submit" class="fi-btn fi-color-primary">{{ __('profile.admin.mark_done') }}</button></form>
                @if ($change->profile_status === 'removed')
                    <form method="post" action="{{ route('platform.directory.profile.restore', $change->profile_id) }}">@csrf<button type="submit" class="fi-btn">{{ __('profile.admin.restore') }}</button></form>
                @endif
            </article>
        @empty
            <p>{{ __('profile.admin.none') }}</p>
        @endforelse
    </x-filament::section>

    <x-filament::section :heading="__('profile.admin.reports')">
        @forelse ($reports as $report)
            <article class="operations-form">
                <strong>{{ __('profile.report_'.$report->kind) }} · {{ $report->reference }}</strong>
                <span>{{ $report->contact_email }}</span>
                <p>{{ $report->message }}</p>
                <form method="post" action="{{ route('platform.directory.report.done', $report->id) }}">@csrf<button type="submit" class="fi-btn fi-color-primary">{{ __('profile.admin.mark_done') }}</button></form>
            </article>
        @empty
            <p>{{ __('profile.admin.none') }}</p>
        @endforelse
    </x-filament::section>

    <x-filament::section :heading="__('profile.admin.import')" collapsible collapsed>
        <p>{{ __('profile.admin.import_help') }}</p>
        <form method="post" action="{{ route('platform.directory.import') }}" enctype="multipart/form-data" class="operations-form">
            @csrf
            <input type="file" name="file" accept=".csv,text/csv,text/plain" required>
            <button type="submit" class="fi-btn fi-color-primary">{{ __('profile.admin.import_submit') }}</button>
        </form>
    </x-filament::section>
</x-filament-panels::page>
