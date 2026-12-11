<x-layouts.app :title="__('training.demo.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }}"><x-brand-logo /></a>
        </header>
        <h1>{{ __('training.demo.title') }}</h1>
        <p class="demo-banner" role="note"><strong>{{ __('training.demo.badge') }}</strong> {{ __('training.demo.hidden_result') }}</p>
        @if ($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
        <form method="post" action="{{ route('demo.submit') }}" class="training-question-list">
            @csrf
            @foreach ($questions as $question)
                <fieldset class="feature-card">
                    <legend>{{ $loop->iteration }}. {{ $question['text'] }}</legend>
                    @if ($question['image'])
                        <img class="training-image" src="{{ asset('img/questions/'.$question['image']) }}" alt="{{ __('training.demo.image_alt') }}" width="160" height="160">
                    @endif
                    @foreach ($question['options'] as $key => $text)
                        <label><input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $key }}" @checked(old('answers.'.$question['id']) === $key) required> {{ $text }}</label>
                    @endforeach
                </fieldset>
            @endforeach
            <button class="button button-accent" type="submit">{{ __('training.submit') }}</button>
        </form>
    </main>
</x-layouts.app>
