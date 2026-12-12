<x-layouts.app :title="__('learning.portal.title')">
    <x-slot:head><link rel="stylesheet" href="{{ asset('css/learning.css') }}"></x-slot:head>
    <main class="shell portal-content learning" id="main">
        <header class="portal-header">
            <a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a>
        </header>
        <h1>{{ __('learning.portal.title') }}</h1>
        <p class="learning-lead">{{ __('learning.portal.lead') }}</p>

        @if ($resume)
            <section class="feature-card learning-resume" aria-labelledby="resume-title">
                <h2 id="resume-title">{{ __('learning.portal.resume') }}</h2>
                <p>{{ $resume->localized('title') }}</p>
                <a class="button button-accent" href="{{ route('student.learning.lesson', $resume->id) }}">{{ __('learning.portal.continue') }}</a>
            </section>
        @endif

        @if ($assignments->isNotEmpty())
            <section class="feature-card" aria-labelledby="assigned-title">
                <h2 id="assigned-title">{{ __('learning.portal.assigned') }}</h2>
                <ul class="portal-lines">
                    @foreach ($assignments as $assignment)
                        <li>
                            <a href="{{ route('student.learning.lesson', $assignment->lesson_id) }}">{{ $assignment->lesson->localized('title') }}</a>
                            @if ($assignment->due_on)
                                <x-sign :tone="$assignment->due_on->isPast() && ! $assignment->due_on->isToday() ? 'stop' : 'info'">{{ __('learning.portal.due', ['date' => $assignment->due_on->format('d.m.Y.')]) }}</x-sign>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($recommendations !== [])
            <section class="feature-card" aria-labelledby="recommend-title">
                <h2 id="recommend-title">{{ __('learning.portal.recommend') }}</h2>
                <p>{{ __('learning.portal.recommend_hint') }}</p>
                <ul class="portal-lines">
                    @foreach ($recommendations as $item)
                        <li>
                            <a href="{{ route('student.learning.lesson', $item['lesson']->id) }}">{{ $item['lesson']->localized('title') }}</a>
                            <x-sign tone="warn">{{ $item['reason'] === 'weak_area' ? __('learning.portal.reason_weak', ['area' => $item['area'], 'percent' => $item['percent']]) : __('learning.portal.reason_due', ['area' => $item['area']]) }}</x-sign>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="portal-grid">
            @forelse ($overview as $item)
                <article class="feature-card learning-course-card">
                    <h2><a href="{{ route('student.learning.course', $item['course']->id) }}">{{ $item['course']->localized('title') }}</a></h2>
                    <p>{{ $item['course']->localized('summary') }}</p>
                    <p class="learning-meta"><x-sign tone="info">{{ $item['course']->category }}</x-sign>
                        @if ($item['course']->organization_id === null)<span>{{ __('learning.portal.platform_pack') }}</span>@endif</p>
                    <div class="learning-meter">
                        <progress max="100" value="{{ $item['percent'] }}" aria-label="{{ __('learning.portal.progress', ['done' => $item['done'], 'total' => $item['total']]) }}"></progress>
                        <b>{{ $item['percent'] }} %</b>
                    </div>
                    <p>{{ __('learning.portal.progress', ['done' => $item['done'], 'total' => $item['total']]) }}</p>
                    <a class="button button-outline" href="{{ route('student.learning.course', $item['course']->id) }}">{{ $item['next'] ? __('learning.portal.next') : __('learning.portal.open') }}</a>
                </article>
            @empty
                <p class="portal-empty">{{ $hasEnrollment ? __('learning.portal.none_published') : __('learning.portal.no_enrollment') }}</p>
            @endforelse
        </div>
        <p class="directory-note">{{ __('learning.disclaimer') }}</p>
    </main>
</x-layouts.app>
