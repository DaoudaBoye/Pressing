<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Http\Middleware;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Console SaaS : l'administrateur de la plateforme voit toutes les entreprises.
 * Le contournement est limité aux routes /api/v1/platform protégées par le guard « platform ».
 */
final class PlatformScope
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $this->context->bypass(fn () => $next($request));
    }
}
