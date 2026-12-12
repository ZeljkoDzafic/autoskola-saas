<div class="learning learning-preview">
    <link rel="stylesheet" href="{{ asset('css/learning.css') }}">
    <p class="learning-meta">{{ \App\Domain\Learning\ContentStatus::from($lesson->status)->label() }} · v{{ $lesson->version }}</p>
    @if ($lesson->summary)<p class="learning-lead">{{ $lesson->summary }}</p>@endif
    <div class="learning-body"><x-learning.blocks :blocks="$lesson->blocks ?? []" :preview="true" /></div>
</div>
