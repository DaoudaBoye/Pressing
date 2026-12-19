<?php

declare(strict_types=1);

namespace App\Modules\System\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class HealthChecker
{
    public function run(): HealthReport
    {
        return new HealthReport(
            database: $this->check(fn () => DB::select('select 1')),
            cache: $this->check(function () {
                $key = 'health:'.Str::random(8);
                Cache::put($key, true, 5);
                $ok = Cache::pull($key) === true;
                if (! $ok) {
                    throw new \RuntimeException('cache read failed');
                }
            }),
            checkedAt: CarbonImmutable::now(),
        );
    }

    private function check(callable $probe): bool
    {
        try {
            $probe();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
