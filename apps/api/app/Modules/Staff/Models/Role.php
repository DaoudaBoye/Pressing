<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Core\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Rôle propre à une entreprise.
 *
 * @property int $id
 * @property string $public_id
 * @property int $tenant_id
 * @property string $name
 * @property ?string $label
 * @property ?string $description
 * @property bool $is_locked
 */
final class Role extends SpatieRole
{
    use BelongsToTenant;
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return ['is_locked' => 'boolean'];
    }
}
