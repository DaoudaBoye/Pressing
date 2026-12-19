<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtre toute requête Eloquent sur le tenant courant. Sans contexte, ne renvoie rien
 * (fermé par défaut), sauf contournement explicite.
 */
final class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->hasTenant()) {
            $builder->where($model->qualifyColumn('tenant_id'), $context->id());

            return;
        }

        if (! $context->isBypassing()) {
            $builder->whereRaw('false');
        }
    }
}
