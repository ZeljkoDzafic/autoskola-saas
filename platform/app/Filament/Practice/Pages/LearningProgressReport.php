<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Learning\LearningReport;
use App\Domain\Learning\LearningScope;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\LearningAssignment;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Napredak kursa po polazniku: procitano, kviz polozen, zadnja aktivnost i obavezne teme (rok, gotovo). Samo pregled; CSV izvoz. */
final class LearningProgressReport extends Page
{
    protected static ?string $slug = 'ucenje-izvjestaj';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected string $view = 'filament.practice.learning-report';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', LearningAssignment::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('learning.report.nav');
    }

    public function getTitle(): string
    {
        return __('learning.report.nav');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $course = request()->query('course');
        $course = is_string($course) && preg_match('/^[0-9a-f-]{36}$/i', $course) === 1 ? $course : null;

        return [
            'courses' => LearningScope::publishedCourses()->get(),
            'selected' => $course,
            'rows' => app(LearningReport::class)->rows((string) app(TenantContext::class)->id(), $course),
        ];
    }
}
