<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Modules\Platform\Domain\PlatformRole;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Administrateur de la plateforme SaaS (équipe éditeur), distinct du personnel des pressings.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property PlatformRole $role
 * @property bool $is_active
 * @property ?CarbonImmutable $last_login_at
 */
final class PlatformUser extends Authenticatable
{
    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => PlatformRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'immutable_datetime',
        ];
    }
}
