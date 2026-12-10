<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Billing\Plans\EntitlementService;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

final class SchoolSubscription extends Page
{
    protected static ?string $slug = 'pretplata';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.school-subscription';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->id();

        return $user instanceof User && $organizationId !== null
            && $user->organizationMemberships()->where('organization_id', $organizationId)
                ->whereIn('role', ['owner', 'admin'])->where('active_from', '<=', today())
                ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>=', today()))->exists();
    }

    public static function getNavigationLabel(): string
    {
        return __('plans.title');
    }

    public function getTitle(): string
    {
        return __('plans.title');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organization = Organization::query()->findOrFail(app(TenantContext::class)->id());
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organization->id,
            'action' => 'subscription.viewed', 'resource_type' => 'organization', 'resource_id' => $organization->id,
        ]);

        $plans = app(EntitlementService::class);

        return ['organization' => $organization, 'state' => $plans->state($organization->id), 'usage' => $plans->overview($organization->id), 'selfServe' => (bool) config('plans.self_serve_billing')];
    }
}
