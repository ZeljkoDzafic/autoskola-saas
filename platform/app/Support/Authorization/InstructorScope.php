<?php

declare(strict_types=1);

namespace App\Support\Authorization;

use App\Models\Instructor;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

/**
 * Instruktor (uloga `instructor`) vidi i mijenja SAMO svoje termine, ispite, predavanja i dnevnik.
 * Ostale uloge osoblja (admin, recepcija) nisu ogranicene. Instruktor bez vezanog zapisa instruktora ne vidi nista.
 */
final class InstructorScope
{
    public static function restricted(User $user): bool
    {
        $orgId = app(TenantContext::class)->id();
        if ($orgId === null) {
            return false;
        }

        return (bool) app(InstructorScopeCache::class)->remember('restricted:'.$user->id.':'.$orgId, fn (): bool => OrganizationMembership::query()->where('organization_id', $orgId)->where('user_id', $user->id)
            ->where('role', Role::Instructor->value)->exists()
            && ! OrganizationMembership::query()->where('organization_id', $orgId)->where('user_id', $user->id)
                ->whereIn('role', [Role::SchoolAdmin->value, Role::PlatformAdmin->value, Role::Receptionist->value])->exists());
    }

    /** Id instruktora vezanog za korisnika u aktivnoj organizaciji (ili null). */
    public static function instructorId(User $user): ?string
    {
        $orgId = app(TenantContext::class)->id();

        return app(InstructorScopeCache::class)->remember('id:'.$user->id.':'.$orgId, fn (): ?string => Instructor::withoutGlobalScopes()
            ->where('organization_id', $orgId)->where('user_id', $user->id)->value('id'));
    }

    /** Je li korisnik smije raditi s terminima tog instruktora. */
    public static function owns(User $user, ?string $instructorId): bool
    {
        if (! self::restricted($user)) {
            return true;
        }
        $own = self::instructorId($user);

        return $own !== null && $own === $instructorId;
    }
}
