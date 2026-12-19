<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Resources;

use App\Modules\System\Services\HealthReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property HealthReport $resource
 */
final class HealthResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{status: 'ok'|'degraded', checks: array{database: 'ok'|'failed', cache: 'ok'|'failed'}, time: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->resource->isHealthy() ? 'ok' : 'degraded',
            'checks' => [
                'database' => $this->resource->database ? 'ok' : 'failed',
                'cache' => $this->resource->cache ? 'ok' : 'failed',
            ],
            'time' => $this->resource->checkedAt->toIso8601String(),
        ];
    }
}
