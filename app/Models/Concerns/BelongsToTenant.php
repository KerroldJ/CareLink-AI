<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin Model
 */
trait BelongsToTenant
{
    /**
     * The school campus tenant this record belongs to.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Determine whether this record belongs to the given school campus.
     */
    public function belongsToTenant(Tenant|int $tenant): bool
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;

        return $this->tenant_id !== null && (int) $this->tenant_id === (int) $tenantId;
    }

    /**
     * Scope query to a specific school campus tenant.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForTenant(Builder $query, Tenant|int $tenant): Builder
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;

        return $query->where($this->qualifyColumn('tenant_id'), $tenantId);
    }

    /**
     * Scope query to the currently active Spatie tenant, if one is set.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForCurrentTenant(Builder $query): Builder
    {
        $currentTenant = Tenant::current();

        if ($currentTenant === null) {
            return $query;
        }

        return $query->where($this->qualifyColumn('tenant_id'), $currentTenant->getKey());
    }
}
