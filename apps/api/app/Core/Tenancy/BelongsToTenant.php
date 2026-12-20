<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * À utiliser sur tout modèle métier : scope automatique, tenant_id posé à la création
 * depuis le contexte serveur et jamais modifiable ensuite.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if ($context->hasTenant()) {
                if ($model->getAttribute('tenant_id') !== null && (int) $model->getAttribute('tenant_id') !== $context->id()) {
                    throw new LogicException('Création refusée : tenant différent du contexte courant.');
                }
                $model->setAttribute('tenant_id', $context->id());

                return;
            }

            if (! $context->isBypassing() || $model->getAttribute('tenant_id') === null) {
                throw new LogicException('Création refusée : aucun tenant dans le contexte courant.');
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw new LogicException('Le tenant d\'un enregistrement ne peut pas changer.');
            }
        });
    }

    public function initializeBelongsToTenant(): void
    {
        $this->guarded = array_values(array_unique([...$this->guarded, 'tenant_id']));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
