<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\Tenant;
use App\Modules\Platform\Actions\ChangeTenantStatus;
use App\Modules\Platform\Actions\CreateTenant;
use App\Modules\Platform\Http\Requests\CreateTenantRequest;
use App\Modules\Platform\Http\Requests\UpdateTenantRequest;
use App\Modules\Platform\Http\Resources\TenantResource;
use App\Modules\Platform\Models\PlatformUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class TenantController
{
    /**
     * Entreprises clientes. Filtres : search (nom, e-mail, téléphone), status.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tenants = $this->withCounts(Tenant::query())
            ->when($request->string('search')->trim()->toString(), function (Builder $q, string $search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like)->orWhere('phone', 'ilike', $like));
            })
            ->when($request->string('status')->toString(), fn (Builder $q, string $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->cursorPaginate(min($request->integer('per_page', 25), 100));

        return TenantResource::collection($tenants);
    }

    /** Ouvrir une entreprise : entreprise, première agence, rôles et propriétaire. */
    public function store(CreateTenantRequest $request, CreateTenant $create): JsonResponse
    {
        $tenant = $create($request->validated());

        return (new TenantResource($this->withCounts(Tenant::query())->findOrFail($tenant->id)))
            ->response()
            ->setStatusCode(201);
    }

    /** Détail d'une entreprise. */
    public function show(Tenant $tenant): TenantResource
    {
        return new TenantResource($this->withCounts(Tenant::query())->findOrFail($tenant->id));
    }

    /** Modifier une entreprise (coordonnées, fin d'essai). */
    public function update(UpdateTenantRequest $request, Tenant $tenant, AuditLogger $audit): TenantResource
    {
        $this->ensureCanManage($request);
        $tenant->fill($request->validated())->save();
        $audit->record('tenant.updated', $tenant, AuditLogger::diff($tenant), $tenant->id);

        return $this->show($tenant);
    }

    /** Suspendre une entreprise (motif obligatoire). Ses employés ne peuvent plus se connecter. */
    public function suspend(Request $request, Tenant $tenant, ChangeTenantStatus $status): TenantResource
    {
        $this->ensureCanManage($request);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'motif']);

        return $this->show($status->suspend($tenant, $data['reason']));
    }

    /** Réactiver une entreprise suspendue. */
    public function reactivate(Request $request, Tenant $tenant, ChangeTenantStatus $status): TenantResource
    {
        $this->ensureCanManage($request);

        return $this->show($status->reactivate($tenant));
    }

    /**
     * @param  Builder<Tenant>  $query
     * @return Builder<Tenant>
     */
    private function withCounts(Builder $query): Builder
    {
        return $query->select('tenants.*')
            ->selectSub('select count(*) from agencies where agencies.tenant_id = tenants.id', 'agencies_count')
            ->selectSub('select count(*) from users where users.tenant_id = tenants.id', 'users_count');
    }

    private function ensureCanManage(Request $request): void
    {
        /** @var PlatformUser $admin */
        $admin = $request->user('platform');
        if (! $admin->role->canManageTenants()) {
            throw new AccessDeniedHttpException('Action réservée aux super administrateurs.');
        }
    }
}
