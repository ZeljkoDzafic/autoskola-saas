<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Scheduling\VehicleWeekBoard as Board;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Lesson;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Sedmicna dispecerska tabla po vozilima (u istom vizuelnom jeziku kao dnevna tabla). */
final class VehicleWeekBoard extends Page
{
    protected static ?string $slug = 'sedmica-vozila';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?int $navigationSort = -5;

    protected string $view = 'filament.practice.vehicle-week-board';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Lesson::class) && Gate::allows('viewAny', Vehicle::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('scheduling.vehicle_week');
    }

    public function getTitle(): string
    {
        return __('scheduling.vehicle_week');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $timezone = (string) config('app.timezone');
        $start = CarbonImmutable::now($timezone);
        $requested = request()->query('week');
        if (is_string($requested) && preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/D', $requested) === 1
            && checkdate((int) substr($requested, 5, 2), (int) substr($requested, 8, 2), (int) substr($requested, 0, 4))) {
            $start = CarbonImmutable::parse($requested, $timezone);
        }
        $organizationId = (string) app(TenantContext::class)->id();
        $board = Board::build($organizationId, $start, $timezone);

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId, 'action' => 'schedule.vehicle_week_viewed',
            'resource_type' => 'schedule', 'context' => json_encode(['week' => $board['start']->toDateString()], JSON_THROW_ON_ERROR),
        ]);

        return $board + [
            'previous' => self::getUrl(['week' => $board['start']->subWeek()->toDateString()]),
            'next' => self::getUrl(['week' => $board['start']->addWeek()->toDateString()]),
        ];
    }
}
