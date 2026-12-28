<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use LogicException;

/** Isolation par boutique : échoue fermé sans utilisateur authentifié. */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $tenantId = Auth::user()?->tenant_id;

            $tenantId
                ? $query->where($query->qualifyColumn('tenant_id'), $tenantId)
                : $query->whereRaw('1 = 0');
        });

        static::creating(function ($model): void {
            $model->tenant_id = Auth::user()?->tenant_id ?? $model->tenant_id;

            if (! $model->tenant_id) {
                throw new LogicException('Aucune boutique pour '.$model::class);
            }
        });
    }
}
