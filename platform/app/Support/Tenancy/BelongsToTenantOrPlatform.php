<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Za sadrzaj ucenja: red pripada skoli (organization_id) ili je globalni paket platforme (organization_id IS NULL).
 * Scope je ergonomija upita; stvarnu granicu drzi RLS (globalni red je citljiv samo u statusu 'published'). Bez tenant konteksta
 * vraca se samo globalni sadrzaj (nikad tudji skolski redovi).
 */
trait BelongsToTenantOrPlatform
{
    public static function bootBelongsToTenantOrPlatform(): void
    {
        static::addGlobalScope('tenant_or_platform', function (Builder $builder): void {
            $table = $builder->getModel()->getTable();
            $context = app(TenantContext::class);

            if (! $context->has()) {
                $builder->whereNull($table.'.organization_id');

                return;
            }
            $builder->where(function (Builder $query) use ($table, $context): void {
                $query->where($table.'.organization_id', $context->id())->orWhereNull($table.'.organization_id');
            });
        });
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function isPlatformOwned(): bool
    {
        return $this->getAttribute('organization_id') === null;
    }
}
