<x-filament-panels::page>
    <x-filament::section>
        <p><strong>{{ __('registers.stamp.pending') }}</strong></p>
        <p>{{ __('registers.ui.intro') }} <small>{{ __('registers.ui.template') }}: {{ $templateCode }}</small></p>
    </x-filament::section>

    @foreach (['matricna' => $canMatricna, 'teorija' => $canTheory, 'instruktor' => $instructors->isNotEmpty()] as $type => $allowed)
        @continue(! $allowed)
        <x-filament::section :heading="__('registers.ui.types.'.$type)">
            <form method="get" class="practice-period" data-type="{{ $type }}">
                <label>{{ __('registers.ui.from') }} <input type="date" name="from" value="{{ $from }}" required></label>
                <label>{{ __('registers.ui.to') }} <input type="date" name="to" value="{{ $to }}" required></label>
                @if ($type === 'teorija')
                    <label>{{ __('registers.ui.group') }} <input type="text" name="group" maxlength="60"></label>
                @endif
                @if ($type === 'instruktor')
                    <label>{{ __('registers.ui.instructor') }}
                        <select name="instructor_id" required>@foreach ($instructors as $i) <option value="{{ $i->id }}">{{ $i->display_name }}</option> @endforeach</select>
                    </label>
                @endif
                <x-filament::button tag="button" type="submit" formaction="{{ route('practice.registers.download', ['type' => $type, 'format' => 'pdf']) }}">{{ __('registers.ui.pdf') }}</x-filament::button>
                <x-filament::button tag="button" color="gray" type="submit" formaction="{{ route('practice.registers.download', ['type' => $type, 'format' => 'csv']) }}">{{ __('registers.ui.csv') }}</x-filament::button>
            </form>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
