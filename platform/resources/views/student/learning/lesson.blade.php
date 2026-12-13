<x-layouts.app :title="$lesson->localized('title')">
    <x-slot:head><link rel="stylesheet" href="{{ asset('css/learning.css') }}"></x-slot:head>
    <main class="shell portal-content learning" id="main">
        <header class="portal-header">
            <a href="{{ route('student.learning.course', $course->id) }}">{{ $course->localized('title') }}</a>
        </header>
        <h1>{{ $lesson->localized('title') }}</h1>
        <p class="learning-meta">
            @if ($lesson->estimated_minutes)<span>{{ __('learning.portal.minutes', ['count' => $lesson->estimated_minutes]) }}</span>@endif
            <x-sign :tone="['new' => 'neutral', 'opened' => 'info', 'read' => 'ok', 'quiz_passed' => 'ok'][$row['state']]">{{ __('learning.state.'.$row['state']) }}</x-sign>
            @if ($row['outdated'])<x-sign tone="warn">{{ __('learning.portal.updated') }}</x-sign>@endif
        </p>
        @if (session('learning_read'))<p class="learning-saved" role="status">{{ __('learning.portal.saved_read') }}</p>@endif
        @if ($lesson->localized('summary') !== '')<p class="learning-lead">{{ $lesson->localized('summary') }}</p>@endif
        @if (app()->getLocale() !== 'sr' && empty($lesson->translations[app()->getLocale()]['blocks']))
            <p class="directory-note" role="note">{{ __('learning.portal.untranslated') }}</p>
        @endif

        <article class="learning-body">
            <x-learning.blocks :blocks="$lesson->localizedBlocks()" />
        </article>

        <section class="feature-card learning-actions" aria-labelledby="after-title">
            <h2 id="after-title">{{ __('learning.portal.after_title') }}</h2>
            @error('quiz') <p role="alert">{{ $message }}</p> @enderror
            <form method="post" action="{{ route('student.learning.read', $lesson->id) }}">
                @csrf
                <button class="button {{ $row['read'] ? 'button-outline' : 'button-accent' }}" type="submit">{{ $row['read'] ? __('learning.portal.mark_read_again') : __('learning.portal.mark_read') }}</button>
            </form>

            @if ($quizCount >= (int) config('learning.quiz_min_questions', 3))
                <form method="post" action="{{ route('student.learning.quiz', $lesson->id) }}">
                    @csrf
                    <button class="button button-outline" type="submit">{{ __('learning.portal.quiz_start') }}</button>
                    <small>{{ __('learning.portal.quiz_hint', ['count' => min($quizCount, (int) config('learning.quiz_questions', 5)), 'percent' => \App\Domain\Learning\ProgressTracker::quizPassPercent()]) }}</small>
                </form>
            @else
                <p class="portal-empty">{{ __('learning.quiz.unavailable') }}</p>
            @endif

            @foreach ($practice as $option)
                <form method="post" action="{{ route('student.tests.start') }}">
                    @csrf
                    <input type="hidden" name="bank" value="{{ $option['bank'] }}">
                    <input type="hidden" name="mode" value="practice">
                    <input type="hidden" name="area" value="{{ $option['area'] }}">
                    <button class="button button-outline" type="submit">{{ __('learning.portal.practice', ['area' => $option['area']]) }}</button>
                </form>
            @endforeach

            @if ($lesson->simulator_scenario)
                @if ($simulatorLink)
                    <a class="button button-outline" href="{{ $simulatorLink }}" rel="noopener">{{ __('learning.portal.simulator') }}</a>
                @else
                    <p class="learning-sim-note"><x-sign tone="neutral">{{ __('learning.portal.simulator_soon') }}</x-sign></p>
                @endif
            @endif
        </section>

        <nav class="learning-pager" aria-label="{{ __('learning.portal.pager') }}">
            @if ($previous)<a class="button button-outline" href="{{ route('student.learning.lesson', $previous->id) }}">{{ __('learning.portal.previous') }}</a>@endif
            @if ($next)<a class="button button-accent" href="{{ route('student.learning.lesson', $next->id) }}">{{ __('learning.portal.next_lesson') }}</a>@endif
        </nav>
        <p class="directory-note">{{ __('learning.disclaimer') }}</p>
    </main>
</x-layouts.app>
