<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Modules\Staff\Actions\SaveUser;
use App\Modules\Staff\Actions\SetUserActive;
use App\Modules\Staff\Http\Requests\SaveUserRequest;
use App\Modules\Staff\Http\Resources\UserResource;
use App\Modules\Staff\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class UserController
{
    /**
     * Liste du personnel visible par l'utilisateur.
     *
     * Filtres : search (nom, e-mail, téléphone), agency (id), role (nom), status (active|inactive).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);
        /** @var User $actor */
        $actor = $request->user();

        $users = User::query()
            ->visibleTo($actor)
            ->with(['roles', 'agencies'])
            ->when($request->string('search')->trim()->toString(), function (Builder $q, string $search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like)->orWhere('phone', 'ilike', $like));
            })
            ->when($request->string('agency')->toString(), fn (Builder $q, string $agency) => $q->whereHas('agencies', fn (Builder $a) => $a->where('agencies.public_id', $agency)))
            ->when($request->string('role')->toString(), fn (Builder $q, string $role) => $q->role($role))
            ->when($request->string('status')->toString(), fn (Builder $q, string $status) => $q->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->cursorPaginate(min($request->integer('per_page', 25), 100));

        return UserResource::collection($users);
    }

    /** Créer un employé. */
    public function store(SaveUserRequest $request, SaveUser $save): UserResource
    {
        return new UserResource($save($request->user(), $request->validated()));
    }

    /** Détail d'un employé. */
    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user->load(['roles', 'agencies']));
    }

    /** Modifier un employé (rôles, agences, identifiants, mot de passe). */
    public function update(SaveUserRequest $request, User $user, SaveUser $save): UserResource
    {
        return new UserResource($save($request->user(), $request->validated(), $user));
    }

    /** Réactiver un employé. */
    public function activate(Request $request, User $user, SetUserActive $setActive): UserResource
    {
        Gate::authorize('update', $user);

        return new UserResource($setActive($request->user(), $user, true)->load(['roles', 'agencies']));
    }

    /** Désactiver un employé : il ne peut plus se connecter, son historique est conservé. */
    public function deactivate(Request $request, User $user, SetUserActive $setActive): UserResource
    {
        Gate::authorize('update', $user);

        return new UserResource($setActive($request->user(), $user, false)->load(['roles', 'agencies']));
    }
}
