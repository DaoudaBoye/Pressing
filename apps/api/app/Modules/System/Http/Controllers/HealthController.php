<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Controllers;

use App\Modules\System\Http\Resources\HealthResource;
use App\Modules\System\Services\HealthChecker;
use Illuminate\Http\JsonResponse;

final class HealthController
{
    /**
     * État de santé de l'API et de ses dépendances.
     *
     * Répond 200 si tout fonctionne, 503 si une dépendance est en échec.
     *
     * @unauthenticated
     *
     * @response HealthResource
     */
    public function __invoke(HealthChecker $checker): JsonResponse
    {
        $report = $checker->run();

        return (new HealthResource($report))
            ->response()
            ->setStatusCode($report->isHealthy() ? 200 : 503);
    }
}
