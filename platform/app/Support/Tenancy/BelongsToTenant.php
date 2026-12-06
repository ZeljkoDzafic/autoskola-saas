<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Global scope koji filtrira po organization_id iz TenantContext.
 *
 * ADR-0007 / Ustav §3: ovaj scope je pomoc za ergonomiju upita, NIJE zamjena za policy ni za
 * PostgreSQL Row Level Security. Scope se lako zaobidje — raw query, zaboravljen scope na
 * novom modelu, queue job bez konteksta — RLS na najosjetljivijim tabelama vazi bez obzira
 * na to kako je upit sastavljen i ostaje stvarna linija odbrane.
 *
 * Ako TenantContext nije postavljen, scope NE vraca tiho sve redove — baca
 * MissingTenantContextException, jer je tiha isporuka svih tenant-owned redova gora greska
 * od pucanja aplikacije.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $context = app(TenantContext::class);

            if (! $context->has()) {
                throw new MissingTenantContextException(
                    sprintf('TenantContext nije postavljen prije upita nad %s.', static::class)
                );
            }

            $builder->where($builder->getModel()->getTable().'.organization_id', $context->id());
        });
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return Builder<static> */
    public static function withoutTenantScope(): Builder
    {
        return static::query()->withoutGlobalScope('tenant');
    }
}
