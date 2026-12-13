<x-layouts.app :title="__('training.tests')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a href="{{ route('student.tests.index') }}">{{ __('training.tests') }}</a>
            @if ($test->learning_lesson_id)
                <a href="{{ route('student.learning.lesson', ['lesson' => $test->learning_lesson_id]) }}">{{ __('training.back_to_lesson') }}</a>
            @endif
        </header>
        <h1>{{ $test->status === 'completed' ? __('training.result') : __('training.modes.'.$test->mode) }}</h1>
        @if ($test->status === 'completed')
            <p class="training-score">{{ $test->score }} / {{ $test->max_score }}</p>
            @if ($test->passed !== null)
                <p class="training-verdict">
                    <x-sign :status="$test->passed ? 'passed' : 'failed'">{{ $test->passed ? __('training.passed') : __('training.failed') }}</x-sign>
                    {{ __('training.pass_mark', ['percent' => $test->pass_percent]) }}
                </p>
            @endif
            @if ($test->timed_out)<p role="alert">{{ __('training.timed_out') }}</p>@endif
        @elseif ($secondsLeft !== null)
            <p class="training-timer" role="timer" aria-live="off">{{ __('training.time_left') }}: <b id="timer" data-seconds="{{ $secondsLeft }}">{{ intdiv($secondsLeft, 60) }}:{{ str_pad((string) ($secondsLeft % 60), 2, '0', STR_PAD_LEFT) }}</b></p>
        @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

        <form method="post" action="{{ route('student.tests.submit', $test->id) }}" class="training-question-list" id="test-form">
            @csrf
            @foreach ($test->question_snapshot as $question)
                <fieldset class="feature-card" data-question="{{ $question['id'] }}">
                    <legend>{{ $loop->iteration }}. {{ $question['text'] }}@if (($question['points'] ?? 1) > 1) <small>({{ __('training.weight', ['count' => $question['points']]) }})</small>@endif</legend>
                    @if (! empty($question['multiple']))<p class="directory-note">{{ __('training.multiple_hint') }}</p>@endif
                    @if (! empty($question['image']))
                        <img class="training-image" src="{{ asset('img/questions/'.$question['image']) }}" alt="{{ __('training.image_alt') }}" loading="lazy" width="160" height="160">
                    @endif
                    @foreach ($question['options'] as $option)
                        @if ($test->status === 'completed')
                            <span class="{{ $option['correct'] ? 'training-correct' : '' }}">
                                {{ $option['text'] }}
                                @if ($option['correct']) · {{ __('training.correct') }} @endif
                                @if (in_array($option['id'], $answers->get($question['id'], []), true)) · {{ __('training.your_answer') }} @endif
                            </span>
                        @else
                            <label>
                                @if (! empty($question['multiple']))
                                    <input type="checkbox" name="answers[{{ $question['id'] }}][]" value="{{ $option['id'] }}"
                                        @checked(in_array($option['id'], (array) old('answers.'.$question['id'], []), true))>
                                @else
                                    <input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $option['id'] }}"
                                        @checked(old('answers.'.$question['id']) === $option['id']) @required($test->mode !== 'exam' || $secondsLeft === null)>
                                @endif
                                {{ $option['text'] }}
                            </label>
                        @endif
                    @endforeach
                    @if ($test->status === 'completed' && $question['explanation'])
                        <p class="training-explanation"><b>{{ __('training.explanation') }}:</b> {{ $question['explanation'] }}</p>
                    @elseif ($test->status !== 'completed' && $test->mode !== 'exam')
                        <button class="button button-outline training-check" type="button">{{ __('training.check') }}</button>
                        <p class="training-feedback" role="status" hidden></p>
                    @endif
                </fieldset>
            @endforeach
            @unless ($test->status === 'completed')
                <button class="button button-accent" type="submit">{{ __('training.submit') }}</button>
            @endunless
        </form>
    </main>
    @if ($test->status !== 'completed')
        <script>
            (function () {
                var form = document.getElementById('test-form');
                var timer = document.getElementById('timer');
                if (timer) {
                    var left = parseInt(timer.dataset.seconds, 10);
                    // Ispit: po isteku vremena predaje se ono sto je odgovoreno (neodgovorena pitanja su pogresna).
                    form.querySelectorAll('input[type=radio]').forEach(function (r) { r.required = false; });
                    var tick = setInterval(function () {
                        left -= 1;
                        if (left <= 0) { clearInterval(tick); timer.textContent = '0:00'; form.submit(); return; }
                        timer.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
                    }, 1000);
                }
                var url = @json(route('student.tests.check', $test->id));
                var token = form.querySelector('input[name=_token]').value;
                form.querySelectorAll('.training-check').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var box = btn.closest('fieldset');
                        var chosen = Array.prototype.slice.call(box.querySelectorAll('input:checked'));
                        var out = box.querySelector('.training-feedback');
                        if (!chosen.length) { return; }
                        fetch(url, {
                            method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
                            body: JSON.stringify({question: box.dataset.question, options: chosen.map(function (c) { return c.value; })})
                        }).then(function (r) { return r.ok ? r.json() : null; }).then(function (data) {
                            if (!data) { return; }
                            out.hidden = false;
                            out.textContent = (data.correct ? @json(__('training.right')) : @json(__('training.wrong'))) + (data.explanation ? ' — ' + data.explanation : '');
                            out.className = 'training-feedback ' + (data.correct ? 'is-right' : 'is-wrong');
                        });
                    });
                });
            })();
        </script>
    @endif
</x-layouts.app>
