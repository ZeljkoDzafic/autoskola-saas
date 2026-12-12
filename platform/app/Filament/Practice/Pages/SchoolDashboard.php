<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Reports\SchoolDashboard as Dashboard;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Exam;
use App\Support\Authorization\InstructorScope;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Skolski dashboard (osoblje skole, ne instruktor ogranicen na svoje polaznike): prolaznost, slabe oblasti, polaznici u riziku, popunjenost termina. */
final class SchoolDashboard extends Page
{
    protected static ?string $slug = 'pregled-skole';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.school-dashboard';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::allows('viewAny', Exam::class) && ! InstructorScope::restricted($user);
    }

    public static function getNavigationLabel(): string
    {
        return __('smart.dashboard.nav');
    }

    public function getTitle(): string
    {
        return __('smart.dashboard.nav');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId,
            'action' => 'dashboard.viewed', 'resource_type' => 'report', 'context' => json_encode(['report' => 'school_dashboard'], JSON_THROW_ON_ERROR),
        ]);

        return ['data' => app(Dashboard::class)->build($organizationId)];
    }
}
