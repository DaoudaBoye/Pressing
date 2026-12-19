<?php

declare(strict_types=1);

namespace App\Core\Modules;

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
        foreach ($this->modulePaths() as $path) {
            $migrations = $path.'/Database/Migrations';
            if (is_dir($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }

            $routes = $path.'/routes.php';
            if (is_file($routes) && ! $this->app->routesAreCached()) {
                Route::middleware('api')->prefix('api/v1')->group($routes);
            }
        }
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
