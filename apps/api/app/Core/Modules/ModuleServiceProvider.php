<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Charge les modules métier situés dans app/Modules/<Module> :
 * - routes.php, monté sous /api/v1 avec le groupe de middleware "api" ;
 * - Database/Migrations, ajouté aux chemins de migration.
 */
final class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Policies par convention : Modules/X/Models/Y => Modules/X/Policies/YPolicy.
        Gate::guessPolicyNamesUsing(fn (string $model) => [
            preg_replace('/\\\\Models\\\\(\\w+)$/', '\\\\Policies\\\\$1Policy', $model),
        ]);

        // Les identifiants exposés dans les URL sont des UUID : on rejette tôt le reste.
        foreach (['user', 'agency', 'role', 'tenant', 'customer', 'article_type', 'service', 'service_option', 'order'] as $parameter) {
            Route::pattern($parameter, '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}');
        }

        foreach ($this->modulePaths() as $path) {
            $migrations = $path.'/Database/Migrations';
            if (is_dir($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }

            if ($this->app->runningInConsole()) {
                $this->commands($this->commandsIn($path));
            }

            $routes = $path.'/routes.php';
            if (is_file($routes) && ! $this->app->routesAreCached()) {
                Route::middleware('api')->prefix('api/v1')->group($routes);
            }
        }
    }

    /**
     * Commandes Artisan déclarées dans app/Modules/<Module>/Console.
     *
     * @return list<class-string>
     */
    private function commandsIn(string $path): array
    {
        $module = basename($path);

        return array_map(
            fn (string $file) => "App\\Modules\\{$module}\\Console\\".basename($file, '.php'),
            glob($path.'/Console/*.php') ?: [],
        );
    }

    /**
     * @return list<string>
     */
    private function modulePaths(): array
    {
        $paths = glob(app_path('Modules/*'), GLOB_ONLYDIR) ?: [];
        sort($paths);

        return $paths;
    }
}
