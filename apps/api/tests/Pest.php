<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Tests de fonctionnalités : ceux de tests/Feature et ceux de chaque module
| (app/Modules/<Module>/Tests/Feature) démarrent l'application et utilisent
| une base PostgreSQL de test réinitialisée.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Isolation', '../app/Modules/*/Tests/Feature');

pest()->extend(TestCase::class)->in('Unit');
