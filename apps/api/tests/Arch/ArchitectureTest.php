<?php

declare(strict_types=1);

// Namespaces de code applicatif des modules (hors tests Pest, qui ne sont pas des classes).
$moduleNamespaces = [];
foreach (glob(__DIR__.'/../../app/Modules/*/*', GLOB_ONLYDIR) ?: [] as $dir) {
    if (basename($dir) !== 'Tests') {
        $moduleNamespaces[] = 'App\\Modules\\'.basename(dirname($dir)).'\\'.basename($dir);
    }
}

arch('application code uses strict types')
    ->expect(['App\\Core', 'App\\Http', 'App\\Models', ...$moduleNamespaces])
    ->toUseStrictTypes();

arch('no debugging helpers are left in the code')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'die', 'exit'])
    ->not->toBeUsed();

arch()->preset()->security()->ignoring('App\Core\Money');

arch('core does not depend on business modules')
    ->expect('App\Core')
    ->not->toUse('App\Modules');

$controllerNamespaces = array_map(
    fn (string $dir) => 'App\\Modules\\'.basename(dirname($dir, 2)).'\\Http\\Controllers',
    glob(__DIR__.'/../../app/Modules/*/Http/Controllers', GLOB_ONLYDIR) ?: [],
);

arch('controllers stay thin: no direct database access')
    ->expect($controllerNamespaces)
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\Query\Builder']);

arch('controllers are final')
    ->expect($controllerNamespaces)
    ->toBeFinal();
