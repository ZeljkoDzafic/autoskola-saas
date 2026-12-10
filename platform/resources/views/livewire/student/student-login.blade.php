<main class="shell portal-content" id="main">
    <header class="portal-header">
        <a class="brand" href="{{ route('home') }}" aria-label="Vozačka"><x-brand-logo /></a>
    </header>
    <form class="feature-card learner-login" wire:submit.prevent="login">
        <h1>{{ __('landing.features.students.link') }}</h1>
        <label for="learner-email">{{ __('practice.fields.email') }}</label>
        <input id="learner-email" type="email" autocomplete="username" wire:model="email" required>
        @error('email') <p role="alert">{{ $message }}</p> @enderror
        <label for="learner-password">{{ __('portal.password') }}</label>
        <input id="learner-password" type="password" autocomplete="current-password" wire:model="password" required>
        @error('password') <p role="alert">{{ $message }}</p> @enderror
        <button class="button button-accent button-lg" type="submit" wire:loading.attr="disabled" wire:target="login">{{ __('portal.sign_in') }}</button>
    </form>
</main>
