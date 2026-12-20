<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class DeleteRole
{
    public function __construct(private AuditLogger $audit) {}

    public function __invoke(Role $role): void
    {
        if ($role->is_locked) {
            throw ValidationException::withMessages(['role' => 'Le rôle Propriétaire ne peut pas être supprimé.']);
        }

        if (User::role($role->name)->exists()) {
            throw ValidationException::withMessages(['role' => 'Ce rôle est encore attribué à des employés.']);
        }

        $this->audit->record('role.deleted', $role, ['label' => $role->label]);
        $role->delete();
    }
}
