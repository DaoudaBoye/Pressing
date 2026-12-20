<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Modules\Staff\Actions\DeleteRole;
use App\Modules\Staff\Actions\SaveRole;
use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Http\Requests\SaveRoleRequest;
use App\Modules\Staff\Http\Resources\PermissionResource;
use App\Modules\Staff\Http\Resources\RoleResource;
use App\Modules\Staff\Models\Role;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class RoleController
{
    /** Rôles de l'entreprise avec leurs permissions. */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Role::class);

        return RoleResource::collection(
            Role::query()->with('permissions')
                ->select('roles.*')
                ->selectSub('select count(*) from model_has_roles where model_has_roles.role_id = roles.id', 'users_count')
                ->orderByDesc('is_locked')->orderBy('label')->get()
        );
    }

    /** Créer un rôle personnalisé. */
    public function store(SaveRoleRequest $request, SaveRole $save): RoleResource
    {
        return new RoleResource($save($request->user(), $request->validated()));
    }

    /** Modifier un rôle (sauf Propriétaire). */
    public function update(SaveRoleRequest $request, Role $role, SaveRole $save): RoleResource
    {
        return new RoleResource($save($request->user(), $request->validated(), $role));
    }

    /** Supprimer un rôle non attribué. */
    public function destroy(Role $role, DeleteRole $delete): Response
    {
        Gate::authorize('delete', $role);
        $delete($role);

        return response()->noContent();
    }

    /** Catalogue des permissions disponibles, groupées. */
    /** Catalogue des permissions attribuables à un rôle. */
    public function permissions(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Role::class);

        return PermissionResource::collection(Permission::cases());
    }
}
