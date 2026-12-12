<x-filament-panels::page>
    <p class="smart-note">{{ __('smart.dashboard.privacy_note') }}</p>

    <div class="smart-grid">
        <section class="smart-card gauge-card" aria-labelledby="dash-pass">
            <h2 id="dash-pass">{{ __('smart.dashboard.pass_rate', ['days' => $data['period_days']]) }}</h2>
            @if ($data['pass_rate']['rate'] === null)
                <p class="portal-empty">{{ __('smart.dashboard.no_exams') }}</p>
            @else
                <x-gauge :value="(int) round($data['pass_rate']['rate'])" :max="100" :label="__('passreport.rate')" unit="%" />
                <p>{{ __('passreport.passed') }}: {{ $data['pass_rate']['passed'] }} · {{ __('passreport.failed') }}: {{ $data['pass_rate']['failed'] }}</p>
            @endif
        </section>
        <section class="smart-card gauge-card" aria-labelledby="dash-occ">
            <h2 id="dash-occ">{{ __('smart.dashboard.occupancy', ['days' => $data['occupancy']['days']]) }}</h2>
            @if ($data['occupancy']['percent'] === null)
                <p class="portal-empty">{{ __('smart.dashboard.no_availability') }}</p>
            @else
                <x-gauge :value="$data['occupancy']['percent']" :max="100" :label="__('smart.dashboard.occupancy_short')" unit="%" />
                <p>{{ intdiv($data['occupancy']['booked_minutes'], 60) }} h / {{ intdiv($data['occupancy']['capacity_minutes'], 60) }} h</p>
            @endif
        </section>
    </div>

    @if ($data['occupancy']['by_instructor'] !== [])
        <x-filament::section :heading="__('smart.dashboard.occupancy_by_instructor')">
            <div class="practice-register-table"><table>
                <thead><tr><th>{{ __('practice.fields.instructor_id') }}</th><th>{{ __('smart.dashboard.booked') }}</th><th>{{ __('smart.dashboard.capacity') }}</th><th>%</th></tr></thead>
                <tbody>
                @foreach ($data['occupancy']['by_instructor'] as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ intdiv($row['booked_minutes'], 60) }} h</td><td>{{ intdiv($row['capacity_minutes'], 60) }} h</td><td>{{ $row['percent'] === null ? '-' : $row['percent'].' %' }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </x-filament::section>
    @endif

    <x-filament::section :heading="__('smart.dashboard.weak_areas')" :description="__('smart.dashboard.weak_areas_hint', ['count' => config('training.dashboard.min_area_answers')])">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('training.area') }}</th><th>{{ __('smart.dashboard.correct') }}</th><th>{{ __('smart.dashboard.answers') }}</th><th>{{ __('smart.dashboard.students') }}</th></tr></thead>
            <tbody>
            @forelse ($data['weak_areas'] as $row)
                <tr>
                    <td>{{ $row['area'] }}</td>
                    <td><meter min="0" max="100" low="60" high="85" optimum="100" value="{{ $row['percent'] }}">{{ $row['percent'] }} %</meter> <b>{{ $row['percent'] }} %</b></td>
                    <td>{{ $row['answered'] }}</td><td>{{ $row['students'] }}</td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('smart.dashboard.not_enough_data') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>

    <x-filament::section :heading="__('smart.dashboard.hard_questions')" :description="__('smart.dashboard.hard_questions_hint', ['count' => config('training.dashboard.min_question_answers')])">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('smart.dashboard.question') }}</th><th>{{ __('training.area') }}</th><th>{{ __('smart.dashboard.wrong') }}</th><th>{{ __('smart.dashboard.answers') }}</th></tr></thead>
            <tbody>
            @forelse ($data['hard_questions'] as $row)
                <tr><td class="smart-wrap">{{ $row['text'] }}</td><td>{{ $row['area'] }}</td><td>{{ $row['wrong_percent'] }} %</td><td>{{ $row['answered'] }}</td></tr>
            @empty
                <tr><td colspan="4">{{ __('smart.dashboard.not_enough_data') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>

    <x-filament::section :heading="__('smart.dashboard.inactive', ['days' => config('training.dashboard.inactive_days')])" :description="__('smart.dashboard.inactive_hint')">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('practice.fields.student_id') }}</th><th>{{ __('smart.dashboard.last_activity') }}</th><th>{{ __('smart.dashboard.theory_exam') }}</th></tr></thead>
            <tbody>
            @forelse ($data['inactive'] as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>@if ($row['last_activity'] === null)<x-sign tone="warn">{{ __('smart.dashboard.never') }}</x-sign>@else {{ \Carbon\CarbonImmutable::parse($row['last_activity'])->format('d.m.Y.') }} ({{ $row['days'] }} {{ __('smart.dashboard.days') }}) @endif</td>
                    <td>@if ($row['exam_on'])<x-sign tone="warn">{{ \Carbon\CarbonImmutable::parse($row['exam_on'])->format('d.m.Y.') }}</x-sign>@else - @endif</td>
                </tr>
            @empty
                <tr><td colspan="3">{{ __('portal.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>

    <x-filament::section :heading="__('smart.dashboard.declining')" :description="__('smart.dashboard.declining_hint', ['points' => config('training.dashboard.trend_drop_points')])">
        <div class="practice-register-table"><table>
            <thead><tr><th>{{ __('practice.fields.student_id') }}</th><th>{{ __('smart.dashboard.previous') }}</th><th>{{ __('smart.dashboard.recent') }}</th></tr></thead>
            <tbody>
            @forelse ($data['declining'] as $row)
                <tr><td>{{ $row['name'] }}</td><td>{{ $row['previous'] }} %</td><td>{{ $row['recent'] }} %</td></tr>
            @empty
                <tr><td colspan="3">{{ __('portal.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-filament::section>
</x-filament-panels::page>
