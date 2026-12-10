<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Reports\PassRateReport;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Exam;
use App\Support\Authorization\InstructorScope;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class PassRates extends Page
{
    protected static ?string $slug = 'prolaznost';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.pass-rates';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Exam::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('passreport.nav');
    }

    public function getTitle(): string
    {
        return __('passreport.nav');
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
        $user = auth()->user();
        $own = InstructorScope::restricted($user) ? (InstructorScope::instructorId($user) ?? '00000000-0000-0000-0000-000000000000') : null;

        return ['from' => $from, 'to' => $to, 'report' => app(PassRateReport::class)->build(app(TenantContext::class)->id(), $from, $to, $own)];
    }
}
