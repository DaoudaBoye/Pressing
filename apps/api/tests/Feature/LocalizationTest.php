<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;

it('returns validation messages in French with French attribute names', function () {
    $validator = Validator::make(['email' => 'pas-un-email'], ['email' => ['email'], 'name' => ['required']]);

    expect($validator->errors()->first('email'))->toBe('Le champ e-mail doit être une adresse e-mail valide.')
        ->and($validator->errors()->first('name'))->toBe('Le champ nom est obligatoire.');
});

it('returns French validation errors from the API', function () {
    $this->postJson('/api/v1/auth/login', [])
        ->assertStatus(422)
        ->assertJsonPath('errors.identifier.0', 'Le champ identifiant est obligatoire.');
});
