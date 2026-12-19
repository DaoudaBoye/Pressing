<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\User;

/** Règles communes au catalogue : consultation (catalog.view) et gestion (catalog.manage). */
abstract class CatalogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::CatalogView) || $actor->hasPermission(Permission::CatalogManage);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::CatalogManage);
    }

    public function update(User $actor): bool
    {
        return $actor->hasPermission(Permission::CatalogManage);
    }
}
