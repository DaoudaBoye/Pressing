<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\TenantContext;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Domain\DefaultRole;
use App\Modules\Staff\Domain\RoleAssignmentGuard;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crée ou modifie un employé avec ses rôles et ses agences.
 */
final readonly class SaveUser
{
    public function __construct(
        private TenantContext $context,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{name?: string, email?: ?string, phone?: ?string, password?: ?string, role_ids?: list<string>, agency_ids?: list<string>}  $data
     */
    public function __invoke(User $actor, array $data, ?User $user = null): User
    {
        return DB::transaction(function () use ($actor, $data, $user) {
            $roles = isset($data['role_ids']) ? Role::query()->whereIn('public_id', $data['role_ids'])->with('permissions')->get() : null;
            $agencies = isset($data['agency_ids']) ? Agency::query()->whereIn('public_id', $data['agency_ids'])->get() : null;

            if ($roles !== null) {
                RoleAssignmentGuard::ensureCanAssignRoles($actor, $roles);
            }
            if ($agencies !== null) {
                RoleAssignmentGuard::ensureCanAssignAgencies($actor, $agencies);
            }

            $attributes = array_filter([
                'name' => $data['name'] ?? null,
                'password' => $data['password'] ?? null,
            ], fn ($v) => $v !== null);
            foreach (['email', 'phone'] as $key) {
                if (array_key_exists($key, $data)) {
                    $attributes[$key] = $key === 'email' && $data[$key] !== null ? strtolower($data[$key]) : $data[$key];
                }
            }

            $creating = $user === null;
            $user ??= new User;
            $user->fill($attributes);
            if ($creating) {
                $user->is_active = true;
            }
            $user->save();

            $changes = $creating ? ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone] : AuditLogger::diff($user);

            if ($roles !== null && ! $creating) {
                $this->ensureOwnerRemains($user, $roles);
            }

            if ($roles !== null) {
                $before = $user->roles()->pluck('name')->sort()->values()->all();
                $user->syncRoles($roles);
                $after = $roles->pluck('name')->sort()->values()->all();
                if ($before !== $after) {
                    $changes['roles'] = ['from' => $before, 'to' => $after];
                }
            }

            if ($agencies !== null) {
                $before = $user->agencies()->pluck('code')->sort()->values()->all();
                $user->agencies()->syncWithPivotValues($agencies->pluck('id')->all(), ['tenant_id' => $this->context->id()]);
                $after = $agencies->pluck('code')->sort()->values()->all();
                if ($before !== $after) {
                    $changes['agencies'] = ['from' => $before, 'to' => $after];
                }
            }

            if (isset($data['password']) && ! $creating) {
                $changes['password'] = 'réinitialisé';
            }

            $this->audit->record($creating ? 'user.created' : 'user.updated', $user, $changes);

            return $user->load('roles', 'agencies');
        });
    }

    /** @param Collection<int, Role> $roles */
    private function ensureOwnerRemains(User $user, Collection $roles): void
    {
        $owner = DefaultRole::Owner->value;
        if (! $user->hasRole($owner) || $roles->contains('name', $owner)) {
            return;
        }

        $others = User::role($owner)->where('is_active', true)->whereKeyNot($user->id)->count();
        if ($others === 0) {
            throw ValidationException::withMessages(['role_ids' => 'L\'entreprise doit garder au moins un propriétaire actif.']);
        }
    }
}
