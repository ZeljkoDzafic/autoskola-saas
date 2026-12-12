<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\Installments\OverdueReport;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Invoice;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Pregled dospjelih rata i uplata po polazniku (zbir po valuti i najstarije kasnjenje). Podsjetnici polaznicima idu kroz ReminderService. */
final class OverduePayments extends Page
{
    protected static ?string $slug = 'dospjele-uplate';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.overdue-payments';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Invoice::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('smart.overdue.nav');
    }

    public function getTitle(): string
    {
        return __('smart.overdue.nav');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId,
            'action' => 'overdue.viewed', 'resource_type' => 'report', 'context' => json_encode(['report' => 'overdue_payments'], JSON_THROW_ON_ERROR),
        ]);

        return ['rows' => app(OverdueReport::class)->byStudent($organizationId)];
    }
}
