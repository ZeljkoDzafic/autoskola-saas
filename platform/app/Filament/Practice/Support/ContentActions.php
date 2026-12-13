<?php

declare(strict_types=1);

namespace App\Filament\Practice\Support;

use App\Domain\Learning\ContentStatus;
use App\Domain\Learning\ContentTransitionException;
use App\Domain\Learning\ContentWorkflow;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;

/** Radnje odobravanja sadrzaja ucenja (isti tok za kurs i temu); greske toka se prikazuju kao poruka, ne kao greska servera. */
final class ContentActions
{
    /** @return list<Action> */
    public static function make(): array
    {
        $flow = fn (): ContentWorkflow => app(ContentWorkflow::class);
        $visible = fn (ContentStatus $to): \Closure => fn (LearningCourse|LearningLesson $record): bool => $record->organization_id !== null
            && Gate::allows('update', $record) && $flow()->can($record, $to);

        return [
            Action::make('submit')->label(__('learning.workflow.submit'))->icon('heroicon-o-paper-airplane')->color('warning')->requiresConfirmation()
                ->visible($visible(ContentStatus::AwaitingReview))
                ->action(fn (LearningCourse|LearningLesson $record) => self::run($record, fn ($r, $u) => $flow()->submit($r, $u))),
            Action::make('approve')->label(__('learning.workflow.approve'))->icon('heroicon-o-check-badge')->color('info')
                ->modalHeading(__('learning.workflow.approve'))->modalDescription(__('learning.workflow.approve_hint'))
                ->schema([Textarea::make('note')->label(__('learning.workflow.note'))->maxLength(2000)])
                ->visible(fn (LearningCourse|LearningLesson $record): bool => $record->status === ContentStatus::AwaitingReview->value && $visible(ContentStatus::Reviewed)($record))
                ->action(fn (LearningCourse|LearningLesson $record, array $data) => self::run($record, fn ($r, $u) => $flow()->approve($r, $u, is_string($data['note'] ?? null) ? $data['note'] : null))),
            Action::make('publish')->label(__('learning.workflow.publish'))->icon('heroicon-o-eye')->color('success')->requiresConfirmation()
                ->visible($visible(ContentStatus::Published))
                ->action(fn (LearningCourse|LearningLesson $record) => self::run($record, fn ($r, $u) => $flow()->publish($r, $u))),
            Action::make('unpublish')->label(__('learning.workflow.unpublish'))->icon('heroicon-o-eye-slash')->color('danger')->requiresConfirmation()
                ->visible(fn (LearningCourse|LearningLesson $record): bool => $record->status === ContentStatus::Published->value && $visible(ContentStatus::Reviewed)($record))
                ->action(fn (LearningCourse|LearningLesson $record) => self::run($record, fn ($r, $u) => $flow()->unpublish($r, $u))),
            Action::make('draft')->label(__('learning.workflow.return_draft'))->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->schema([Textarea::make('note')->label(__('learning.workflow.note'))->maxLength(2000)])
                ->visible(fn (LearningCourse|LearningLesson $record): bool => in_array($record->status, [ContentStatus::AwaitingReview->value, ContentStatus::Reviewed->value, ContentStatus::Archived->value], true) && $visible(ContentStatus::Draft)($record))
                ->action(fn (LearningCourse|LearningLesson $record, array $data) => self::run($record, fn ($r, $u) => $flow()->returnToDraft($r, $u, is_string($data['note'] ?? null) ? $data['note'] : null))),
            Action::make('archive')->label(__('learning.workflow.archive'))->icon('heroicon-o-archive-box')->color('gray')->requiresConfirmation()
                ->visible($visible(ContentStatus::Archived))
                ->action(fn (LearningCourse|LearningLesson $record) => self::run($record, fn ($r, $u) => $flow()->archive($r, $u))),
        ];
    }

    /** @param \Closure(LearningCourse|LearningLesson, User): void $do */
    private static function run(LearningCourse|LearningLesson $record, \Closure $do): void
    {
        try {
            $do($record, self::user());
            Notification::make()->success()->title(__('learning.workflow.done'))->send();
        } catch (ContentTransitionException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    private static function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
