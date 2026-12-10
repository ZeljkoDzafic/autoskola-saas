<x-filament-panels::page>
    <div class="practice-week-controls">
        <x-filament::button tag="a" :href="$previous" color="gray">{{ __('scheduling.previous') }}</x-filament::button>
        <strong>{{ $start->format('d.m.Y.') }} – {{ $start->addDays(6)->format('d.m.Y.') }}</strong>
        <x-filament::button tag="a" :href="$next" color="gray">{{ __('scheduling.next') }}</x-filament::button>
    </div>

    <div class="practice-week-grid">
        @for ($day = 0; $day < 7; $day++)
            @php($date = $start->addDays($day))
            <section class="practice-week-day">
                <h2>{{ $date->locale(app()->getLocale())->isoFormat('dddd') }} <time datetime="{{ $date->toDateString() }}">{{ $date->format('d.m.') }}</time></h2>
                @forelse ($events->get($date->toDateString(), []) as $event)
                    @php($practical = $event instanceof \App\Models\Lesson)
                    <a class="practice-week-event {{ $practical ? '' : 'practice-week-theory' }}" href="{{ $practical ? $practicalUrl : $theoryUrl }}">
                        <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->format('H:i') }}–{{ $event->ends_at->format('H:i') }}</time>
                        <strong>{{ $practical ? $event->enrollment?->student?->full_name : $event->title }}</strong>
                        <span>{{ $event->instructor?->display_name }} · {{ $practical ? $event->vehicle?->license_plate : $event->location?->name }}</span>
                        @if ($practical)
                            <x-sign :status="$event->lesson_status->value">{{ __('portal.status.'.$event->lesson_status->value) }}</x-sign>
                        @endif
                    </a>
                @empty
                    <p>{{ __('scheduling.empty') }}</p>
                @endforelse
            </section>
        @endfor
    </div>
</x-filament-panels::page>
