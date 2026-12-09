<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Filament\Practice\Resources\Lessons\LessonResource;
use App\Filament\Practice\Resources\TheoryClasses\TheoryClassResource;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Lesson;
use App\Models\TheoryClass;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class WeeklySchedule extends Page
{
    protected static ?string $slug = 'raspored';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.practice.weekly-schedule';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Lesson::class) && Gate::allows('viewAny', TheoryClass::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('scheduling.weekly');
    }

    public function getTitle(): string
    {
        return __('scheduling.weekly');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        $timezone = config('app.timezone');
        $start = CarbonImmutable::now($timezone)->startOfWeek(CarbonImmutable::MONDAY);
        $requested = request()->query('week');
        if (is_string($requested) && preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/D', $requested)
            && checkdate((int) substr($requested, 5, 2), (int) substr($requested, 8, 2), (int) substr($requested, 0, 4))) {
            $start = CarbonImmutable::parse($requested, $timezone)->startOfWeek(CarbonImmutable::MONDAY);
        }

        $organizationId = app(TenantContext::class)->id();
        $lessons = Lesson::query()->where('organization_id', $organizationId)
            ->where('starts_at', '>=', $start)->where('starts_at', '<', $start->addWeek())
            ->with(['enrollment.student', 'instructor', 'vehicle'])->get();
        $theory = TheoryClass::query()->where('organization_id', $organizationId)
            ->where('starts_at', '>=', $start)->where('starts_at', '<', $start->addWeek())
            ->with(['instructor', 'location'])->get();

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(),
            'acting_organization_id' => $organizationId,
            'action' => 'schedule.viewed',
            'resource_type' => 'schedule',
            'context' => json_encode(['week' => $start->toDateString()], JSON_THROW_ON_ERROR),
        ]);

        return [
            'start' => $start,
            'events' => $lessons->concat($theory)->sortBy('starts_at')
                ->groupBy(fn (Lesson|TheoryClass $event): string => $event->starts_at->setTimezone($timezone)->toDateString()),
            'previous' => self::getUrl(['week' => $start->subWeek()->toDateString()]),
            'next' => self::getUrl(['week' => $start->addWeek()->toDateString()]),
            'practicalUrl' => LessonResource::getUrl(),
            'theoryUrl' => TheoryClassResource::getUrl(),
        ];
    }
}
