<?php

declare(strict_types=1);

namespace App\Core\Audit;

use App\Core\Tenancy\TenantScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Entrée du journal d'audit, en ajout seul (UPDATE et DELETE refusés par la base).
 *
 * @property int $id
 * @property ?int $tenant_id
 * @property string $actor_type
 * @property ?int $actor_id
 * @property ?string $actor_name
 * @property string $action
 * @property ?string $subject_type
 * @property ?string $subject_id
 * @property ?array<string, mixed> $changes
 * @property ?string $ip_address
 * @property CarbonImmutable $created_at
 */
final class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        self::addGlobalScope(new TenantScope);
    }

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
