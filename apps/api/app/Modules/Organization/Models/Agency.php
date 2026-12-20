<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Staff\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $code
 * @property string $name
 * @property ?string $phone
 * @property ?string $address
 * @property bool $is_active
 */
final class Agency extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = ['id', 'public_id'];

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
        return [
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('tenant_id');
    }

    /** @param Builder<Agency> $query */
    public function scopeVisibleTo(Builder $query, User $viewer): void
    {
        if (! $viewer->seesAllAgencies()) {
            $query->whereIn('agencies.id', $viewer->agencyIds());
        }
    }
}
