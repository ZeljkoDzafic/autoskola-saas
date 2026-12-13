<x-layouts.app :title="__('training.tests')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a>
        </header>
        <h1>{{ __('training.tests') }}</h1>

        @error('bank') <p role="alert">{{ $message }}</p> @enderror
        @error('area') <p role="alert">{{ $message }}</p> @enderror

        <section class="feature-card training-progress" aria-labelledby="progress-title">
            <h2 id="progress-title">{{ __('training.progress.title') }}</h2>
            @if ($stats['attempts'] === 0)
                <p>{{ __('training.progress.empty') }}</p>
            @else
                <div class="training-progress-top">
                    <x-gauge :value="$stats['average'] ?? 0" :max="100" :label="__('training.progress.average')" unit="%" />
                    <dl class="training-facts">
                        <div><dt>{{ __('training.progress.attempts') }}</dt><dd>{{ $stats['attempts'] }}</dd></div>
                        <div><dt>{{ __('training.progress.best') }}</dt><dd>{{ $stats['best'] }} %</dd></div>
                        <div><dt>{{ __('training.progress.exams') }}</dt><dd>{{ $stats['exams_passed'] }} / {{ $stats['exams'] }}</dd></div>
                        <div><dt>{{ __('training.progress.open_mistakes') }}</dt><dd>{{ $stats['open_mistakes'] }}</dd></div>
                    </dl>
                </div>
                @if (count($stats['trend']) > 1)
                    <p class="training-trend-label">{{ __('training.progress.trend') }}</p>
                    <ol class="training-trend" aria-label="{{ __('training.progress.trend') }}">
                        @foreach ($stats['trend'] as $percent)
                            <li><span style="height: {{ max(4, $percent) }}%"></span><b>{{ $percent }}</b></li>
                        @endforeach
                    </ol>
                @endif
                @if ($stats['areas'] !== [])
                    <h3>{{ __('training.progress.areas') }}</h3>
                    <ul class="training-areas">
                        @foreach ($stats['areas'] as $row)
                            <li>
                                <span>{{ $row['area'] }}</span>
                                <meter min="0" max="100" low="60" high="85" optimum="100" value="{{ $row['percent'] }}">{{ $row['percent'] }} %</meter>
                                <b>{{ $row['percent'] }} %</b>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </section>

        <section class="feature-card" aria-labelledby="review-title">
            <h2 id="review-title">{{ __('smart.review.title') }}</h2>
            <p>{{ __('smart.review.explain') }}</p>
            @if ($reviewSummary['tracked'] === 0)
                <p class="portal-empty">{{ __('smart.review.empty') }}</p>
            @else
                <p><strong>{{ __('smart.review.mastered', ['mastered' => $reviewSummary['mastered'], 'tracked' => $reviewSummary['tracked']]) }}</strong></p>
                <progress max="{{ $reviewSummary['tracked'] }}" value="{{ $reviewSummary['mastered'] }}" aria-label="{{ __('smart.review.mastered', ['mastered' => $reviewSummary['mastered'], 'tracked' => $reviewSummary['tracked']]) }}"></progress>
                <p><x-sign :tone="$reviewSummary['due'] > 0 ? 'warn' : 'ok'">{{ __('smart.review.due_today', ['count' => $reviewSummary['due']]) }}</x-sign></p>
            @endif
        </section>

        <section class="feature-card" aria-labelledby="reminder-title">
            <h2 id="reminder-title">{{ __('wave4.review_reminder.title') }}</h2>
            @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
            <p>{{ __('wave4.review_reminder.explain') }}</p>
            <form method="post" action="{{ route('student.review-reminder') }}">
                @csrf
                <input type="hidden" name="enabled" value="{{ $reminderOn ? 0 : 1 }}">
                <button class="button button-outline" type="submit">{{ $reminderOn ? __('wave4.review_reminder.disable') : __('wave4.review_reminder.enable') }}</button>
            </form>
            <p><a href="{{ route('student.leaderboard') }}">{{ __('wave4.leaderboard.title') }}</a> · <a href="{{ route('student.skills') }}">{{ __('wave4.skills.title') }}</a></p>
        </section>

        @if ($readinessList !== [])
            <section class="feature-card" aria-labelledby="readiness-title">
                <h2 id="readiness-title">{{ __('smart.readiness.title') }}</h2>
                @foreach ($readinessList as $item)
                    <div class="readiness-item">
                        <h3>{{ $item['bank'] }}
                            <x-sign :tone="['ready' => 'ok', 'almost' => 'info', 'practice' => 'warn', 'insufficient' => 'neutral'][$item['level']]">{{ __('smart.readiness.level.'.$item['level']) }}</x-sign>
                        </h3>
                        @if ($item['level'] === 'insufficient')
                            <p>{{ __('smart.readiness.insufficient', ['have' => $item['attempts'], 'need' => $item['needed_attempts']]) }}</p>
                        @endif
                        <ul class="portal-lines">
                            @foreach ($item['criteria'] as $c)
                                <li>
                                    <span>{{ __('smart.readiness.criteria.'.$c['key'], ['target' => $c['target'], 'area' => $c['detail'] ?? '-']) }}@if ($c['value'] !== null): {{ $c['value'] }} %@endif</span>
                                    <x-sign :tone="$c['met'] === null ? 'neutral' : ($c['met'] ? 'ok' : 'warn')">{{ $c['met'] === null ? __('smart.readiness.no_data') : ($c['met'] ? __('smart.board.met') : __('smart.board.not_met')) }}</x-sign>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <p class="directory-note">{{ __('smart.readiness.disclaimer') }}</p>
            </section>
        @endif

        <div class="portal-grid">
            @forelse ($banks as $bank)
                <article class="feature-card training-bank">
                    <h2>{{ $bank->name }} · {{ $bank->category }}</h2>
                    <p>{{ $bank->description }}</p>
                    <form method="post" action="{{ route('student.tests.start') }}" class="training-mode-form">
                        @csrf
                        <input type="hidden" name="bank" value="{{ $bank->id }}">
                        <button class="button button-accent" type="submit" name="mode" value="exam">{{ __('training.modes.exam') }}</button>
                        <small>{{ __('training.modes.exam_hint', ['count' => $bank->exam_question_count, 'minutes' => $bank->exam_minutes, 'percent' => $bank->pass_percent]) }}</small>
                        <button class="button button-outline" type="submit" name="mode" value="random">{{ __('training.modes.random') }}</button>
                        <button class="button button-outline" type="submit" name="mode" value="mistakes">{{ __('training.modes.mistakes') }}</button>
                        @if ($reviewSummary['due'] > 0)<button class="button button-accent" type="submit" name="mode" value="due">{{ __('training.modes.due') }} ({{ $reviewSummary['due'] }})</button>@endif
                    </form>
                    @if (($areas[$bank->id] ?? []) !== [])
                        <form method="post" action="{{ route('student.tests.start') }}" class="training-mode-form">
                            @csrf
                            <input type="hidden" name="bank" value="{{ $bank->id }}">
                            <input type="hidden" name="mode" value="practice">
                            <label>{{ __('training.area') }}
                                <select name="area" required>
                                    @foreach ($areas[$bank->id] as $area)<option value="{{ $area }}">{{ $area }}</option>@endforeach
                                </select>
                            </label>
                            <button class="button button-outline" type="submit">{{ __('training.modes.practice') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="portal-empty">{{ __('training.no_questions') }}</p>
            @endforelse
        </div>
        <p class="directory-note">{{ __('training.disclaimer') }}</p>

        @if ($attempts->isNotEmpty())
            <section class="feature-card training-history">
                <h2>{{ __('training.history') }}</h2>
                <ul>
                    @foreach ($attempts as $attempt)
                        <li><a href="{{ route('student.tests.show', $attempt->id) }}">
                            {{ $attempt->started_at->format('d.m.Y. H:i') }} · {{ __('training.modes.'.$attempt->mode) }} ·
                            @if ($attempt->status === 'completed')
                                {{ $attempt->score }} / {{ $attempt->max_score }}@if ($attempt->passed !== null) · {{ $attempt->passed ? __('training.passed') : __('training.failed') }}@endif
                            @else
                                {{ __('training.resume') }}
                            @endif
                        </a>@if ($attempt->learning_lesson_id) <a href="{{ route('student.learning.lesson', ['lesson' => $attempt->learning_lesson_id]) }}">{{ __('training.back_to_lesson') }}</a>@endif</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
</x-layouts.app>
