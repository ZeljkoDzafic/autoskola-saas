<x-layouts.app :title="__('training.result')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        </header>
        <h1>{{ __('training.result') }}</h1>
        <p class="demo-banner" role="note"><strong>{{ __('training.demo.badge') }}</strong> {{ __('training.demo.disclaimer') }}</p>
        <p class="training-score">{{ $attempt->score }} / {{ $attempt->total }}</p>
        <div class="training-question-list">
            @foreach ($questions as $question)
                @php($given = $answers[$question['id']] ?? null)
                <fieldset class="feature-card">
                    <legend>{{ $loop->iteration }}. {{ $question['text'] }}</legend>
                    @if ($question['image'])
                        <img class="training-image" src="{{ asset('img/questions/'.$question['image']) }}" alt="{{ __('training.demo.image_alt') }}" width="160" height="160">
                    @endif
                    @foreach ($question['options'] as $key => $text)
                        <span class="{{ $key === $question['correct'] ? 'training-correct' : '' }}">
                            {{ $text }}@if ($key === $question['correct']) · {{ __('training.correct') }}@endif @if ($given === $key) · {{ __('training.your_answer') }}@endif
                        </span>
                    @endforeach
                    <p class="training-explanation"><b>{{ __('training.explanation') }}:</b> {{ $question['explanation'] }}</p>
                </fieldset>
            @endforeach
        </div>
        <p><a class="button button-outline" href="{{ route('home') }}">{{ __('directory.back') }}</a></p>
    </main>
</x-layouts.app>
