<x-filament-panels::page>
    <div class="practice-week-controls">
        <x-filament::button tag="a" :href="$previous" color="gray">{{ __('scheduling.previous') }}</x-filament::button>
        <strong>{{ $start->format('d.m.Y.') }} – {{ $start->addDays(6)->format('d.m.Y.') }}</strong>
        <x-filament::button tag="a" :href="$next" color="gray">{{ __('scheduling.next') }}</x-filament::button>
    </div>
    @if ($truncated) <p role="alert"><x-sign tone="warn">{{ __('scheduling.vehicle_week_truncated') }}</x-sign></p> @endif
    <section class="dispatch" aria-label="{{ __('scheduling.vehicle_week') }}">
        <div class="dispatch-scroll">
            <div class="dispatch-grid dispatch-week">
                <div class="dispatch-row dispatch-axis">
                    <div class="dispatch-who"><strong>{{ __('scheduling.vehicle') }}</strong></div>
                    <div class="dispatch-days">
                        @for ($d = 0; $d < 7; $d++)
                            @php($date = $start->addDays($d))
                            <div><strong>{{ $date->locale(app()->getLocale())->isoFormat('dd') }}</strong> <time datetime="{{ $date->toDateString() }}">{{ $date->format('d.m.') }}</time></div>
                        @endfor
                    </div>
                </div>
                @forelse ($rows as $row)
                    <div class="dispatch-row">
                        <div class="dispatch-who">
                            <strong>{{ $row['vehicle']?->license_plate ?? __('scheduling.no_vehicle') }}</strong>
                            <span>{{ $row['vehicle'] ? trim($row['vehicle']->make.' '.$row['vehicle']->model).' · '.$row['vehicle']->category : '' }}</span>
                        </div>
                        <div class="dispatch-days">
                            @foreach ($row['days'] as $day => $lessons)
                                <div class="dispatch-cell" data-day="{{ $day }}">
                                    @foreach ($lessons as $l)
                                        <a class="dispatch-chip is-{{ $l->lesson_status->value }}" href="{{ route('filament.practice.resources.lessons.index') }}" title="{{ $l->enrollment?->student?->full_name }} · {{ $l->instructor?->display_name }}">
                                            <strong>{{ $l->starts_at->setTimezone(config('app.timezone'))->format('H:i') }}–{{ $l->ends_at->setTimezone(config('app.timezone'))->format('H:i') }}</strong>
                                            <span>{{ $l->enrollment?->student?->full_name }}</span>
                                            <span>{{ $l->instructor?->display_name }}</span>
                                            <x-sign :status="$l->lesson_status->value">{{ __('portal.status.'.$l->lesson_status->value) }}</x-sign>
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="dispatch-empty">{{ __('portal.empty') }}</p>
                @endforelse
            </div>
        </div>
        <ul class="dispatch-legend">
            @foreach (['scheduled', 'completed', 'pending_approval', 'cancelled'] as $st)<li><x-sign :status="$st">{{ __('portal.status.'.$st) }}</x-sign></li>@endforeach
        </ul>
    </section>
</x-filament-panels::page>
