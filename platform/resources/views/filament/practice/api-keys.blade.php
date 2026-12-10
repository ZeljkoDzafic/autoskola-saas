<x-filament-panels::page>
    @unless ($allowed) <p role="alert"><x-sign tone="warn">{{ __('apikeys.not_in_plan') }}</x-sign></p> @endunless
    @if ($revealedSecret)
        <x-filament::section :heading="__('apikeys.secret_title')">
            <p>{{ __('apikeys.secret_hint') }}</p>
            <input type="text" readonly value="{{ $revealedSecret }}" onfocus="this.select()" style="width:100%">
            <x-filament::button wire:click="dismissSecret" color="gray">{{ __('apikeys.dismiss') }}</x-filament::button>
        </x-filament::section>
    @endif
    <x-filament::section :heading="__('apikeys.title')">
        <p><a href="{{ $docsUrl }}">{{ __('apikeys.docs.title') }}</a></p>
        <div class="practice-register-table">
            <table>
                <thead><tr><th>{{ __('apikeys.name') }}</th><th>{{ __('apikeys.prefix') }}</th><th>{{ __('apikeys.scopes') }}</th><th>{{ __('apikeys.expires') }}</th><th>{{ __('apikeys.last_used') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($keys as $key)
                    <tr>
                        <td>{{ $key->name }}</td><td><code>{{ $key->prefix }}…</code></td><td>{{ implode(', ', $key->scopes) }}</td>
                        <td>{{ $key->expires_at->format('d.m.Y.') }} @if ($key->revoked_at) <x-sign tone="stop">{{ __('apikeys.revoked') }}</x-sign> @elseif (! $key->isActive()) <x-sign tone="warn">{{ __('apikeys.expired') }}</x-sign> @endif</td>
                        <td>{{ $key->last_used_at?->format('d.m.Y. H:i') ?? '—' }}</td>
                        <td>@if ($key->isActive() && $allowed)
                            <x-filament::button size="sm" color="gray" wire:click="rotate('{{ $key->id }}')" wire:confirm="{{ __('apikeys.rotate_confirm') }}">{{ __('apikeys.rotate') }}</x-filament::button>
                            <x-filament::button size="sm" color="danger" wire:click="revoke('{{ $key->id }}')" wire:confirm="{{ __('apikeys.revoke_confirm') }}">{{ __('apikeys.revoke') }}</x-filament::button>
                        @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ __('portal.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
