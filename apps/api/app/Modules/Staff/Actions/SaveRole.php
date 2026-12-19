<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Staff\Domain\RoleAssignmentGuard;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class SaveRole
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{label: string, description?: ?string, permissions: list<string>}  $data
     */
    public function __invoke(User $actor, array $data, ?Role $role = null): Role
    {
        if ($role?->is_locked) {
            throw ValidationException::withMessages(['role' => 'Le rôle Propriétaire ne peut pas être modifié.']);
        }

        RoleAssignmentGuard::ensureCanGrantPermissions($actor, $data['permissions']);

        return DB::transaction(function () use ($data, $role) {
            $creating = $role === null;
            $role ??= new Role(['guard_name' => 'web', 'name' => $this->uniqueName($data['label'])]);
            $role->label = $data['label'];
            $role->description = $data['description'] ?? null;
            $role->save();

            $before = $creating ? [] : $role->permissions()->pluck('name')->sort()->values()->all();
            $role->syncPermissions($data['permissions']);
            $after = collect($data['permissions'])->sort()->values()->all();

            $this->audit->record($creating ? 'role.created' : 'role.updated', $role, array_filter([
                'label' => $role->label,
                'permissions' => $before !== $after ? ['from' => $before, 'to' => $after] : null,
            ]));

            return $role->load('permissions');
        });
    }

    private function uniqueName(string $label): string
    {
        $base = Str::slug($label, '_') ?: 'role';
        $name = $base;
        $i = 2;
        while (Role::query()->where('name', $name)->exists()) {
            $name = "{$base}_{$i}";
            $i++;
        }

        return $name;
    }
}
