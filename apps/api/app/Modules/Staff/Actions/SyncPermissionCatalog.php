<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Modules\Staff\Domain\Permission;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Aligne la table des permissions sur le catalogue du code (idempotent).
 */
final readonly class SyncPermissionCatalog
{
    public function __construct(private PermissionRegistrar $registrar) {}

    public function __invoke(): void
    {
        $now = now();
        foreach (Permission::cases() as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $permission->value, 'guard_name' => 'web'],
                ['updated_at' => $now, 'created_at' => $now],
            );
        }

        $this->registrar->forgetCachedPermissions();
    }
}
