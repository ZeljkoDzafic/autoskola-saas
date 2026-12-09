<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Enrollment;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class EnrollmentRegister extends Page
{
    protected static ?string $slug = 'maticna-knjiga';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected string $view = 'filament.practice.enrollment-register';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Enrollment::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.register');
    }

    public function getTitle(): string
    {
        return __('reports.register');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $data = request()->validate(['year' => ['nullable', 'integer', 'min:1900', 'max:2100']]);
        $year = (int) ($data['year'] ?? today()->year);
        $organizationId = app(TenantContext::class)->id();
        $enrollments = Enrollment::query()->where('organization_id', $organizationId)
            ->where('enrolled_on', '>=', today()->setDate($year, 1, 1))
            ->where('enrolled_on', '<', today()->setDate($year + 1, 1, 1))
            ->with('student')->orderBy('enrolled_on')->orderBy('id')->paginate(30)->withQueryString();

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId,
            'action' => 'register.viewed', 'resource_type' => 'enrollments',
            'context' => json_encode(['year' => $year, 'page' => $enrollments->currentPage()], JSON_THROW_ON_ERROR),
        ]);

        return compact('year', 'enrollments');
    }
}
