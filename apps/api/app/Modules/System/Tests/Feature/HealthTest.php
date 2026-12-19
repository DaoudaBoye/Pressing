<?php

declare(strict_types=1);
use Illuminate\Support\Facades\Cache;

it('reports a healthy API with its dependencies', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('checks.database', 'ok')
        ->assertJsonPath('checks.cache', 'ok');
});

it('reports a degraded API with 503 when a dependency fails', function () {
    Cache::shouldReceive('put')->andThrow(new RuntimeException('redis down'));

    $this->getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertJsonPath('status', 'degraded')
        ->assertJsonPath('checks.cache', 'failed')
        ->assertJsonPath('checks.database', 'ok');
});
