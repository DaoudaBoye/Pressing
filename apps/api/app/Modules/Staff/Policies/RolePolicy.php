<?php

declare(strict_types=1);

namespace App\Modules\Staff\Policies;

use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;

final class RolePolicy
{
    /** La liste des rôles sert aussi à attribuer des rôles aux employés. */
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::RolesManage) || $actor->hasPermission(Permission::UsersManage);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::RolesManage);
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->hasPermission(Permission::RolesManage);
    }

    public function delete(User $actor, Role $role): bool
    {
        return $actor->hasPermission(Permission::RolesManage);
    }
}
