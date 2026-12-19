<?php

declare(strict_types=1);

namespace App\Modules\System\Services;

use Carbon\CarbonImmutable;

final readonly class HealthReport
{
    public function __construct(
        public bool $database,
        public bool $cache,
        public CarbonImmutable $checkedAt,
    ) {}

    public function isHealthy(): bool
    {
        return $this->database && $this->cache;
    }
}
