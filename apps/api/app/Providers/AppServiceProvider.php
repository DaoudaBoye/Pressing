<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Plafond par adresse IP et par écran de connexion (employés / console SaaS séparés).
        // La protection anti-force brute par identifiant est dans les actions de connexion (5/min).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)
            ->by(($request->route()?->getName() ?? 'login').'|'.$request->ip()));
    }
}
