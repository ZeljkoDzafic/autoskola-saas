<x-layouts.app :title="__('training.tests')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a href="{{ route('student.tests.index') }}">{{ __('training.tests') }}</a>
        </header>
        <h1>{{ $test->status === 'completed' ? __('training.result') : __('training.tests') }}</h1>
        @if ($test->status === 'completed')
            <p class="training-score">{{ $test->score }} / {{ $test->max_score }}</p>
        @endif
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif

        <form method="post" action="{{ route('student.tests.submit', $test->id) }}" class="training-question-list">
            @csrf
            @foreach ($test->question_snapshot as $question)
                <fieldset class="feature-card">
                    <legend>{{ $loop->iteration }}. {{ $question['text'] }}</legend>
                    @foreach ($question['options'] as $option)
                        @if ($test->status === 'completed')
                            <span class="{{ $option['correct'] ? 'training-correct' : '' }}">
                                {{ $option['text'] }}
                                @if ($option['correct']) · {{ __('training.correct') }} @endif
                                @if ($answers->get($question['id']) === $option['id']) · {{ __('training.your_answer') }} @endif
                            </span>
                        @else
                            <label>
                                <input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $option['id'] }}"
                                    @checked(old('answers.'.$question['id']) === $option['id']) required>
                                {{ $option['text'] }}
                            </label>
                        @endif
                    @endforeach
                    @if ($test->status === 'completed' && $question['explanation'])
                        <p>{{ $question['explanation'] }}</p>
                    @endif
                </fieldset>
            @endforeach
            @unless ($test->status === 'completed')
                <button class="button button-accent" type="submit">{{ __('training.submit') }}</button>
            @endunless
        </form>
    </main>
</x-layouts.app>
