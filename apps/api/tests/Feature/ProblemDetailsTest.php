<?php

declare(strict_types=1);

use App\Core\Http\ProblemDetails;
use Illuminate\Support\Facades\Route;

it('renders unknown API routes as RFC 9457 problem details', function () {
    $this->getJson('/api/v1/does-not-exist')
        ->assertNotFound()
        ->assertHeader('Content-Type', ProblemDetails::CONTENT_TYPE)
        ->assertJson([
            'type' => 'about:blank',
            'title' => 'Ressource introuvable',
            'status' => 404,
            'instance' => '/api/v1/does-not-exist',
        ]);
});

it('renders validation errors with the invalid fields', function () {
    Route::post('/api/v1/_test/validation', fn () => request()->validate(['phone' => 'required']))
        ->middleware('api');

    $this->postJson('/api/v1/_test/validation', [])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', ProblemDetails::CONTENT_TYPE)
        ->assertJsonPath('status', 422)
        ->assertJsonStructure(['errors' => ['phone']]);
});

it('hides internal error details when debug is off', function () {
    config(['app.debug' => false]);
    Route::get('/api/v1/_test/boom', fn () => throw new RuntimeException('secret'))->middleware('api');

    $this->getJson('/api/v1/_test/boom')
        ->assertStatus(500)
        ->assertJsonPath('detail', 'Une erreur inattendue est survenue.')
        ->assertJsonMissingPath('debug');
});
