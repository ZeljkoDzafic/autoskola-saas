<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Reports\VehicleCostReport;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class VehicleCosts extends Page
{
    protected static ?string $slug = 'troskovi-vozila';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Fleet;

    protected string $view = 'filament.practice.vehicle-costs';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Vehicle::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet.costs.nav');
    }

    public function getTitle(): string
    {
        return __('fleet.costs.nav');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $dates = request()->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
        ]);
        $from = isset($dates['from']) ? CarbonImmutable::createFromFormat('!Y-m-d', $dates['from']) : CarbonImmutable::today()->startOfYear();
        $to = isset($dates['to']) ? CarbonImmutable::createFromFormat('!Y-m-d', $dates['to']) : CarbonImmutable::today();

        return ['from' => $from, 'to' => $to, 'rows' => app(VehicleCostReport::class)->build(app(TenantContext::class)->id(), $from, $to)];
    }
}
