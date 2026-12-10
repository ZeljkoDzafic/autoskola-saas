<x-layouts.app :title="__('privacy.confirm.title.'.$kind)">
    <main class="shell portal-content" id="main">
        <h1>{{ __('privacy.confirm.title.'.$kind) }}</h1>
        <p>{{ __('privacy.confirm.body.'.$kind, ['days' => $days]) }}</p>
        <form method="post" action="{{ request()->fullUrl() }}">
            @csrf
            <button class="button button-accent" type="submit">{{ __('privacy.confirm.button.'.$kind) }}</button>
        </form>
    </main>
</x-layouts.app>
