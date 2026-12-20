<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les requêtes viennent de l'application web : Sanctum active la session (cookie).
        $this->withHeader('Referer', 'http://localhost:3000/');
    }

    protected function tearDown(): void
    {
        if ($this->app !== null) {
            $this->app->make(TenantContext::class)->clear();
            if ($this->app->resolved(PermissionRegistrar::class)) {
                $this->app->make(PermissionRegistrar::class)->setPermissionsTeamId(null);
            }
        }

        parent::tearDown();
    }
}
