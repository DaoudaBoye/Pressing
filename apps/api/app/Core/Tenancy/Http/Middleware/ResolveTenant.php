<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Http\Middleware;

use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Détermine l'entreprise de la requête à partir de l'employé authentifié, jamais à partir
 * d'une donnée envoyée par le client, et vérifie que l'entreprise et l'employé sont actifs.
 */
final class ResolveTenant
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private readonly TenantContext $context,
        private readonly PermissionRegistrar $permissions,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! isset($user->tenant_id)) {
            throw new AuthenticationException;
        }

        if (! $user->is_active) {
            throw new HttpException(403, 'Votre compte est désactivé.');
        }

        /** @var Tenant|null $tenant */
        $tenant = Tenant::query()->find($user->tenant_id);

        if ($tenant === null || ! $tenant->status->allowsAccess()) {
            throw new HttpException(403, 'Le compte de votre entreprise est suspendu. Contactez le support.');
        }

        if (! $tenant->status->allowsWrites() && ! in_array($request->method(), self::SAFE_METHODS, true)) {
            throw new HttpException(423, 'Le compte de votre entreprise est en lecture seule.');
        }

        $this->context->set($tenant);
        $this->permissions->setPermissionsTeamId($tenant->id);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return $next($request);
    }

    public function terminate(): void
    {
        $this->context->clear();
    }
}
