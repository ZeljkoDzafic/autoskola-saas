@props(['blocks' => [], 'preview' => false])
{{-- Blokovi teme. Tekst se uvijek escapuje; SVG se prikazuje samo ako prodje SafeSvg (vlastiti crtezi znakova i shema, ili provjeren SVG slike). --}}
@foreach (\App\Domain\Learning\LessonBlocks::normalize($blocks) as $block)
    @php($data = $block['data'])
    @switch ($block['type'])
        @case('heading')
            <h2 class="learning-h">{{ $data['text'] ?? '' }}</h2>
            @break
        @case('text')
            @foreach (preg_split('/\R{1,}/', trim((string) ($data['body'] ?? ''))) ?: [] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
            @break
        @case('list')
            <ul class="learning-list">
                @foreach (preg_split('/\R/', trim(is_array($data['items'] ?? null) ? implode("\n", $data['items']) : (string) ($data['items'] ?? ''))) ?: [] as $item)
                    @if (trim($item) !== '')<li>{{ $item }}</li>@endif
                @endforeach
            </ul>
            @break
        @case('image')
            @php($svg = trim((string) ($data['svg'] ?? '')))
            @php($src = trim((string) ($data['src'] ?? '')))
            <figure class="learning-figure">
                @if ($svg !== '' && \App\Support\SafeSvg::isSafe($svg))
                    <div class="learning-art" role="img" aria-label="{{ $data['alt'] ?? '' }}">{!! $svg !!}</div>
                @elseif ($src !== '' && preg_match('#^learning/[A-Za-z0-9/_.-]+\.png$#', $src) === 1)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($src) }}" alt="{{ $data['alt'] ?? '' }}" loading="lazy" decoding="async">
                @endif
                @if (! empty($data['caption']))<figcaption>{{ $data['caption'] }}</figcaption>@endif
            </figure>
            @break
        @case('sign')
        @case('scheme')
            @php($graphic = \App\Domain\Learning\LessonGraphics::svg((string) ($data['key'] ?? '')))
            @if ($graphic !== '')
                <figure class="learning-figure learning-{{ $block['type'] }}">
                    <div class="learning-art">{!! $graphic !!}</div>
                    @if (! empty($data['caption']))<figcaption>{{ $data['caption'] }}</figcaption>@endif
                    @if (! empty($data['legend']))<p class="learning-legend">{{ $data['legend'] }}</p>@endif
                </figure>
            @endif
            @break
        @case('remember')
            <aside class="learning-remember" aria-label="{{ __('learning.block.remember') }}">
                <strong>{{ __('learning.block.remember') }}</strong>
                <p>{{ $data['body'] ?? '' }}</p>
            </aside>
            @break
        @case('verify')
            @if ($preview)
                <aside class="learning-verify" role="note"><strong>{{ __('learning.block.verify') }}</strong> <p>{{ $data['note'] ?? '' }}</p></aside>
            @endif
            @break
    @endswitch
@endforeach
