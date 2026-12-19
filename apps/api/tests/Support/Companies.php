<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Modules\Organization\Models\Agency;
use App\Modules\Platform\Actions\CreateTenant;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée de vraies entreprises de test par le même chemin que la console SaaS.
 */
final class Companies
{
    /**
     * @return array{tenant: Tenant, owner: User, agency: Agency}
     */
    public static function create(string $name = 'Pressing Test', string $agencyCode = 'PRI'): array
    {
        $email = Str::slug($name).'-'.Str::lower(Str::random(6)).'@example.test';

        $tenant = app(CreateTenant::class)([
            'name' => $name,
            'agency' => ['code' => $agencyCode, 'name' => 'Agence principale'],
            'owner' => ['name' => "Propriétaire {$name}", 'email' => $email, 'password' => 'secret123'],
        ]);

        return self::within($tenant, fn () => [
            'tenant' => $tenant,
            'owner' => User::query()->where('email', $email)->firstOrFail(),
            'agency' => Agency::query()->firstOrFail(),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function within(Tenant $tenant, callable $callback): mixed
    {
        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenant->id);

        try {
            return app(TenantContext::class)->runAs($tenant, $callback);
        } finally {
            $registrar->setPermissionsTeamId($previous);
        }
    }

    /**
     * Crée un employé avec un rôle par défaut, rattaché aux agences données.
     *
     * @param  list<Agency>  $agencies
     */
    public static function employee(Tenant $tenant, string $role, array $agencies, array $attributes = []): User
    {
        return self::within($tenant, function () use ($role, $agencies, $attributes, $tenant) {
            $user = User::factory()->create($attributes);
            $user->assignRole(Role::query()->where('name', $role)->firstOrFail());
            $user->agencies()->attach(array_map(fn (Agency $a) => $a->id, $agencies), ['tenant_id' => $tenant->id]);

            return $user->fresh();
        });
    }

    public static function agency(Tenant $tenant, string $code, string $name = 'Agence'): Agency
    {
        return self::within($tenant, fn () => Agency::query()->create(['code' => $code, 'name' => $name, 'is_active' => true]));
    }
}
