<x-layouts.app :title="__('wave4.skills.title')">
    <main class="shell portal-content" id="main">
        <header class="portal-header"><a href="{{ route('student.portal') }}">{{ __('landing.portal') }}</a></header>
        <h1>{{ __('wave4.skills.title') }}</h1>
        <p>{{ __('wave4.skills.explain') }}</p>
        @forelse ($maps as $category => $map)
            <section class="feature-card" aria-labelledby="skills-{{ $category }}">
                <h2 id="skills-{{ $category }}">{{ __('wave4.skills.category', ['category' => $category]) }}</h2>
                <ul class="portal-lines">
                    @foreach ($map as $row)
                        <li>
                            <span>{{ __('wave4.skills.names.'.$row['skill']) }}</span>
                            <x-sign :tone="$row['level'] === null ? 'neutral' : ['warn', 'info', 'ok'][$row['level']]">{{ $row['level'] === null ? __('wave4.skills.unrated') : __('wave4.skills.level.'.$row['level']) }}</x-sign>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="portal-empty">{{ __('portal.empty') }}</p>
        @endforelse
        <p><small>{{ __('wave4.skills.disclaimer') }}</small></p>
    </main>
</x-layouts.app>
