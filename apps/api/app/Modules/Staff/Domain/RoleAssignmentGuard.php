<?php

declare(strict_types=1);

namespace App\Modules\Staff\Domain;

use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Empêche l'escalade de privilèges : on ne peut attribuer que des rôles dont toutes les
 * permissions sont déjà les siennes, et seulement des agences auxquelles on a accès.
 */
final class RoleAssignmentGuard
{
    /** @param Collection<int, Role> $roles */
    public static function ensureCanAssignRoles(User $actor, Collection $roles): void
    {
        $actorPermissions = $actor->getAllPermissions()->pluck('name');

        foreach ($roles as $role) {
            $missing = $role->permissions->pluck('name')->diff($actorPermissions);
            if ($missing->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'role_ids' => "Vous ne pouvez pas attribuer le rôle « {$role->label} » : il dépasse vos propres droits.",
                ]);
            }
        }
    }

    /** @param Collection<int, Agency> $agencies */
    public static function ensureCanAssignAgencies(User $actor, Collection $agencies): void
    {
        foreach ($agencies as $agency) {
            if (! $actor->canAccessAgency($agency)) {
                throw ValidationException::withMessages([
                    'agency_ids' => "Vous n'avez pas accès à l'agence « {$agency->name} ».",
                ]);
            }
        }
    }

    /** @param list<string> $permissionNames */
    public static function ensureCanGrantPermissions(User $actor, array $permissionNames): void
    {
        $missing = collect($permissionNames)->diff($actor->getAllPermissions()->pluck('name'));
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'permissions' => 'Vous ne pouvez pas accorder des permissions que vous n\'avez pas.',
            ]);
        }
    }
}
