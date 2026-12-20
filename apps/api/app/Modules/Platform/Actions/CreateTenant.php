<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantStatus;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Actions\CreateDefaultRoles;
use App\Modules\Staff\Domain\DefaultRole;
use App\Modules\Staff\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ouvre une entreprise cliente : l'entreprise, sa première agence, ses rôles par défaut
 * et son propriétaire, en une seule transaction.
 */
final readonly class CreateTenant
{
    public function __construct(
        private TenantContext $context,
        private CreateDefaultRoles $createDefaultRoles,
        private PermissionRegistrar $permissions,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{
     *     name: string, phone?: ?string, email?: ?string, address?: ?string, trial_days?: int,
     *     agency: array{code: string, name: string, phone?: ?string, address?: ?string},
     *     owner: array{name: string, email?: ?string, phone?: ?string, password: string}
     * }  $data
     */
    public function __invoke(array $data): Tenant
    {
        return $this->context->bypass(fn () => DB::transaction(function () use ($data) {
            $trialDays = $data['trial_days'] ?? 14;

            $tenant = Tenant::query()->create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'status' => TenantStatus::Trialing,
                'trial_ends_at' => now()->addDays($trialDays),
                'phone' => $data['phone'] ?? null,
                'email' => isset($data['email']) ? strtolower($data['email']) : null,
                'address' => $data['address'] ?? null,
            ]);

            $previousTeam = $this->permissions->getPermissionsTeamId();

            $this->context->runAs($tenant, function () use ($tenant, $data) {
                $this->permissions->setPermissionsTeamId($tenant->id);
                ($this->createDefaultRoles)();

                $agency = Agency::query()->create([
                    'code' => strtoupper($data['agency']['code']),
                    'name' => $data['agency']['name'],
                    'phone' => $data['agency']['phone'] ?? null,
                    'address' => $data['agency']['address'] ?? null,
                    'is_active' => true,
                ]);

                $owner = new User([
                    'name' => $data['owner']['name'],
                    'email' => isset($data['owner']['email']) ? strtolower($data['owner']['email']) : null,
                    'phone' => $data['owner']['phone'] ?? null,
                    'password' => $data['owner']['password'],
                ]);
                $owner->is_active = true;
                $owner->save();
                $owner->assignRole(DefaultRole::Owner->value);
                $owner->agencies()->attach($agency->id, ['tenant_id' => $tenant->id]);
            });

            $this->permissions->setPermissionsTeamId($previousTeam);
            $this->audit->record('tenant.created', $tenant, ['name' => $tenant->name, 'trial_days' => $trialDays], $tenant->id);

            return $tenant;
        }));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'pressing';
        $slug = $base;
        $i = 2;
        while (Tenant::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
