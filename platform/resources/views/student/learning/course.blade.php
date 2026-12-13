<x-layouts.app :title="$detail['course']->localized('title')">
    <x-slot:head><link rel="stylesheet" href="{{ asset('css/learning.css') }}"></x-slot:head>
    <main class="shell portal-content learning" id="main">
        <header class="portal-header">
            <a href="{{ route('student.learning.index') }}">{{ __('learning.portal.title') }}</a>
        </header>
        <h1>{{ $detail['course']->localized('title') }}</h1>
        <p class="learning-lead">{{ $detail['course']->localized('summary') }}</p>
        @if (session('learning_locked'))<p role="alert">{{ __('learning.portal.locked_message') }}</p>@endif

        <section class="feature-card learning-course-top" aria-labelledby="course-progress">
            <h2 id="course-progress">{{ __('learning.portal.course_progress') }}</h2>
            <x-gauge :value="$detail['percent']" :max="100" :label="__('learning.portal.course_progress')" unit="%" />
            <p>{{ __('learning.portal.progress', ['done' => $detail['done'], 'total' => $detail['total']]) }}</p>
            @if ($detail['next'])
                <a class="button button-accent" href="{{ route('student.learning.lesson', $detail['next']->id) }}">{{ __('learning.portal.continue') }}</a>
            @endif
        </section>

        @foreach ($detail['chapters'] as $chapter)
            <section class="learning-chapter" aria-labelledby="chapter-{{ $loop->index }}">
                <h2 id="chapter-{{ $loop->index }}">{{ $chapter['chapter']?->localized('title') ?? __('learning.portal.other_lessons') }}</h2>
                <ol class="learning-path">
                    @foreach ($chapter['lessons'] as $row)
                        @php($lesson = $row['lesson'])
                        <li class="learning-step is-{{ $row['state'] }} @if ($row['locked']) is-locked @endif">
                            @if ($row['locked'])
                                <span class="learning-step-title">{{ $lesson->localized('title') }}</span>
                                <x-sign tone="neutral">{{ __('learning.portal.locked', ['title' => $row['blocked_by'][0]->localized('title')]) }}</x-sign>
                            @else
                                <a class="learning-step-title" href="{{ route('student.learning.lesson', $lesson->id) }}">{{ $lesson->localized('title') }}</a>
                                <span class="learning-badges">
                                    <x-sign :tone="['new' => 'neutral', 'opened' => 'info', 'read' => 'ok', 'quiz_passed' => 'ok'][$row['state']]">{{ __('learning.state.'.$row['state']) }}</x-sign>
                                    @if ($row['assignment'])<x-sign tone="warn">{{ __('learning.portal.required') }}</x-sign>@endif
                                    @if ($row['outdated'])<x-sign tone="warn">{{ __('learning.portal.updated') }}</x-sign>@endif
                                    @if ($row['quiz_best'] !== null)<small>{{ __('learning.portal.quiz_best', ['percent' => $row['quiz_best']]) }}</small>@endif
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endforeach
        <p class="directory-note">{{ __('learning.disclaimer') }}</p>
    </main>
</x-layouts.app>
