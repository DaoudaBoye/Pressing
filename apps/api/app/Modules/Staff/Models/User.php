<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Domain\Permission;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Membre du personnel d'un pressing.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property ?string $email
 * @property ?string $phone
 * @property bool $is_active
 * @property ?CarbonImmutable $last_login_at
 * @property Collection<int, Agency> $agencies
 */
final class User extends Authenticatable
{
    use BelongsToTenant;
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use HasUuids;

    protected $guarded = ['id', 'public_id', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected string $guard_name = 'web';

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsToMany<Agency, $this> */
    public function agencies(): BelongsToMany
    {
        return $this->belongsToMany(Agency::class)->withPivot('tenant_id');
    }

    /**
     * Vérifie une permission à partir des rôles de l'employé, chargés depuis la base.
     *
     * On n'utilise pas hasPermissionTo() de spatie : son cache, partagé entre entreprises,
     * associe chaque permission aux rôles visibles lors de sa construction, donc à ceux
     * d'une seule entreprise (portée tenant sur Role). Il refuserait à tort les autres.
     */
    public function hasPermission(Permission $permission): bool
    {
        return $this->getAllPermissions()->contains('name', $permission->value);
    }

    public function seesAllAgencies(): bool
    {
        return $this->hasPermission(Permission::AllAgencies);
    }

    /** @return list<int> */
    public function agencyIds(): array
    {
        return $this->agencies()->pluck('agencies.id')->map(fn ($id) => (int) $id)->all();
    }

    public function canAccessAgency(Agency $agency): bool
    {
        return $this->seesAllAgencies() || in_array($agency->id, $this->agencyIds(), true);
    }

    /**
     * Employés visibles par cet utilisateur : tous s'il voit toutes les agences,
     * sinon ceux qui partagent au moins une de ses agences.
     *
     * @param  Builder<User>  $query
     */
    public function scopeVisibleTo(Builder $query, User $viewer): void
    {
        if ($viewer->seesAllAgencies()) {
            return;
        }

        $agencyIds = $viewer->agencyIds();
        $query->where(fn (Builder $q) => $q
            ->whereKey($viewer->id)
            ->orWhereHas('agencies', fn (Builder $a) => $a->whereIn('agencies.id', $agencyIds)));
    }
}
