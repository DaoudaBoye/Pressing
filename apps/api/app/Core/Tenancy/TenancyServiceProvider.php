<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use App\Core\Tenancy\Auth\TenantAwareUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn (Application $app) => new TenantContext($app['db']->connection()));
    }

    public function boot(): void
    {
        Auth::provider('tenant-aware', fn (Application $app, array $config) => new TenantAwareUserProvider(
            $app['hash'],
            $config['model'],
        ));

        // Un job ne doit jamais hériter du contexte du job précédent du même worker.
        Event::listen(JobProcessing::class, fn () => $this->app->make(TenantContext::class)->clear());
        Event::listen(JobProcessed::class, fn () => $this->app->make(TenantContext::class)->clear());
    }
}
