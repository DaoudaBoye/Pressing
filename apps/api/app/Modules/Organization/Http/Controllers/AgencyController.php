<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Modules\Organization\Actions\SaveAgency;
use App\Modules\Organization\Http\Requests\SaveAgencyRequest;
use App\Modules\Organization\Http\Resources\AgencyResource;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class AgencyController
{
    /** Agences accessibles à l'utilisateur. */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Agency::class);
        /** @var User $actor */
        $actor = $request->user();

        return AgencyResource::collection(
            Agency::query()->visibleTo($actor)->withCount('users')->orderBy('name')->get()
        );
    }

    /** Créer une agence. */
    public function store(SaveAgencyRequest $request, SaveAgency $save): AgencyResource
    {
        return new AgencyResource($save($request->validated()));
    }

    /** Détail d'une agence. */
    public function show(Agency $agency): AgencyResource
    {
        Gate::authorize('view', $agency);

        return new AgencyResource($agency->loadCount('users'));
    }

    /** Modifier ou désactiver une agence (les agences ne sont jamais supprimées). */
    public function update(SaveAgencyRequest $request, Agency $agency, SaveAgency $save): AgencyResource
    {
        return new AgencyResource($save($request->validated(), $agency));
    }
}
