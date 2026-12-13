<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/learning.css') }}">
    <p>{{ __('learning.platform.intro') }}</p>
    <p><strong>{{ __('learning.platform.recommendation') }}</strong></p>
    <label for="review-note">{{ __('learning.workflow.note') }}</label>
    <textarea id="review-note" wire:model="note" rows="2" maxlength="2000" style="width:100%"></textarea>

    @forelse ($courses as $course)
        <section class="fi-section" style="margin-top:1rem">
            <h2>{{ $course->title }} ({{ $course->category }}) · {{ \App\Domain\Learning\ContentStatus::from($course->status)->label() }}</h2>
            <p>
                @foreach (['awaiting_review' => 'submit', 'reviewed' => 'approve', 'published' => 'publish', 'draft' => 'return_draft'] as $to => $label)
                    <button type="button" class="fi-link" wire:click="move('course', '{{ $course->id }}', '{{ $to }}')" wire:confirm="{{ __('learning.platform.confirm') }}">{{ __('learning.workflow.'.$label) }}</button>
                @endforeach
            </p>
            <ul>
                @foreach ($lessons[$course->id] ?? [] as $lesson)
                    <li style="margin-bottom:.75rem">
                        <strong>{{ $lesson->title }}</strong> · v{{ $lesson->version }} · {{ \App\Domain\Learning\ContentStatus::from($lesson->status)->label() }}
                        @if ($lesson->needsVerification())<span class="fi-badge" style="color:#b91c1c"> · {{ __('learning.lesson.verification_open') }}</span>@endif
                        <div>
                            @foreach (['awaiting_review' => 'submit', 'reviewed' => ($lesson->status === 'published' ? 'unpublish' : 'approve'), 'published' => 'publish', 'draft' => 'return_draft', 'archived' => 'archive'] as $to => $label)
                                <button type="button" class="fi-link" wire:click="move('lesson', '{{ $lesson->id }}', '{{ $to }}')" wire:confirm="{{ __('learning.platform.confirm') }}">{{ __('learning.workflow.'.$label) }}</button>
                            @endforeach
                        </div>
                        <details>
                            <summary>{{ __('learning.lesson.preview') }}</summary>
                            <div class="learning learning-preview"><div class="learning-body"><x-learning.blocks :blocks="$lesson->blocks ?? []" :preview="true" /></div></div>
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p>{{ __('learning.platform.empty') }}</p>
    @endforelse
</x-filament-panels::page>
