<?php

declare(strict_types=1);

namespace App\Filament\Platform\Pages;

use App\Domain\Learning\ContentStatus;
use App\Domain\Learning\ContentTransitionException;
use App\Domain\Learning\ContentWorkflow;
use App\Domain\Learning\StarterPack;
use App\Domain\Platform\Operations;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Pocetni paket ucenja platforme (organization_id NULL): pregled, stručno odobravanje i objava po temi. Sadrzaj je nacrt dok ga stručnjak
 * ne odobri; objava traži uklonjene oznake [PROVJERA]. Sadrzaj se mijenja u repozitorijumu (database/seeders/data/learning) i ponovo ucitava;
 * ovdje se samo odobrava i objavljuje. Samo platformski administrator.
 */
final class LearningStarterPack extends Page
{
    protected static ?string $slug = 'ucenje-paket';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.platform.learning-starter-pack';

    public string $note = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    public static function getNavigationLabel(): string
    {
        return __('learning.platform.nav');
    }

    public function getTitle(): string
    {
        return __('learning.platform.nav');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        return app(Operations::class)->run(fn (): array => [
            'courses' => LearningCourse::withoutGlobalScopes()->whereNull('organization_id')->orderBy('sort_order')->get(),
            'lessons' => LearningLesson::withoutGlobalScopes()->whereNull('organization_id')->orderBy('sort_order')->get()->groupBy('course_id'),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('install')->label(__('learning.platform.install'))->icon(Heroicon::OutlinedArrowDownTray)->requiresConfirmation()->modalDescription(__('learning.platform.install_hint'))
                ->action(function (): void {
                    abort_unless(self::canAccess(), 403);
                    $stats = app(StarterPack::class)->install();
                    app(Operations::class)->audit('learning.starter_pack_installed', 'learning_courses');
                    Notification::make()->success()->title(__('learning.platform.installed', ['created' => $stats['lessons_created'], 'updated' => $stats['lessons_updated']]))->send();
                }),
        ];
    }

    public function move(string $kind, string $id, string $to): void
    {
        abort_unless(self::canAccess(), 403);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $status = ContentStatus::tryFrom($to);
        abort_if($status === null || ! in_array($kind, ['course', 'lesson'], true), 422);
        $note = trim($this->note) !== '' ? trim($this->note) : null;

        try {
            $item = app(Operations::class)->run(fn () => $kind === 'course' ? LearningCourse::withoutGlobalScopes()->whereNull('organization_id')->findOrFail($id) : LearningLesson::withoutGlobalScopes()->whereNull('organization_id')->findOrFail($id));
            $flow = app(ContentWorkflow::class);
            match ($status) {
                ContentStatus::AwaitingReview => $flow->submit($item, $user),
                ContentStatus::Reviewed => $item->status === ContentStatus::Published->value ? $flow->unpublish($item, $user) : $flow->approve($item, $user, $note),
                ContentStatus::Published => $flow->publish($item, $user),
                ContentStatus::Draft => $flow->returnToDraft($item, $user, $note),
                ContentStatus::Archived => $flow->archive($item, $user),
            };
            $this->note = '';
            Notification::make()->success()->title(__('learning.workflow.done'))->send();
        } catch (ContentTransitionException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
