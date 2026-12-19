<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Modules\Staff\Domain\DefaultRole;
use App\Modules\Staff\Models\Role;

/**
 * Crée les rôles par défaut dans l'entreprise du contexte courant.
 */
final class CreateDefaultRoles
{
    public function __invoke(): void
    {
        foreach (DefaultRole::cases() as $default) {
            $role = Role::query()->create([
                'name' => $default->value,
                'guard_name' => 'web',
                'label' => $default->label(),
                'is_locked' => $default->isLocked(),
            ]);
            $role->syncPermissions(array_map(fn ($p) => $p->value, $default->permissions()));
        }
    }
}
