<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantStatus;
use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Dakar', 'PLT');
});

it('logs a staff member in by e-mail and returns their profile', function () {
    $owner = $this->company['owner'];

    $this->postJson('/api/v1/auth/login', ['identifier' => strtoupper($owner->email), 'password' => 'secret123'])
        ->assertNoContent();

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $owner->email)
        ->assertJsonPath('company.name', 'Pressing Dakar')
        ->assertJsonPath('roles.0.name', 'owner')
        ->assertJsonPath('agencies.0.code', 'PLT')
        ->assertJsonFragment(['users.manage']);
});

it('logs a staff member in by phone in local format', function () {
    Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']], ['phone' => '+221771234567', 'email' => null]);

    $this->postJson('/api/v1/auth/login', ['identifier' => '77 123 45 67', 'password' => 'secret123'])
        ->assertNoContent();

    $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.phone', '+221771234567');
});

it('rejects a wrong password without revealing whether the account exists', function () {
    $this->postJson('/api/v1/auth/login', ['identifier' => $this->company['owner']->email, 'password' => 'wrong'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.identifier.0', 'Identifiant ou mot de passe incorrect.');

    $this->postJson('/api/v1/auth/login', ['identifier' => 'nobody@example.test', 'password' => 'wrong'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.identifier.0', 'Identifiant ou mot de passe incorrect.');
});

it('locks out after five failed attempts', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/login', ['identifier' => $this->company['owner']->email, 'password' => 'wrong']);
    }

    $this->postJson('/api/v1/auth/login', ['identifier' => $this->company['owner']->email, 'password' => 'secret123'])
        ->assertStatus(429)
        ->assertJsonPath('title', 'Trop de tentatives');
});

it('refuses deactivated staff', function () {
    $cashier = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);
    Companies::within($this->company['tenant'], fn () => $cashier->forceFill(['is_active' => false])->save());

    $this->postJson('/api/v1/auth/login', ['identifier' => $cashier->email, 'password' => 'secret123'])
        ->assertUnprocessable();
});

it('refuses staff of a suspended company, even with an open session', function () {
    $owner = $this->company['owner'];
    $this->actingAs($owner)->getJson('/api/v1/auth/me')->assertOk();

    $this->company['tenant']->forceFill(['status' => TenantStatus::Suspended])->save();

    $this->actingAs($owner)->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('detail', 'Le compte de votre entreprise est suspendu. Contactez le support.');

    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->postJson('/api/v1/auth/login', ['identifier' => $owner->email, 'password' => 'secret123'])
        ->assertUnprocessable();
});

it('allows only reads for a company in read-only mode', function () {
    $owner = $this->company['owner'];
    $this->company['tenant']->forceFill(['status' => TenantStatus::ReadOnly])->save();

    $this->actingAs($owner)->getJson('/api/v1/agencies')->assertOk();
    $this->actingAs($owner)->postJson('/api/v1/agencies', ['code' => 'NEW', 'name' => 'Nouvelle'])
        ->assertStatus(423);
});

it('requires authentication for tenant routes', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('title', 'Non authentifié');
});

it('changes the password after checking the current one', function () {
    $owner = $this->company['owner'];

    $this->actingAs($owner)->putJson('/api/v1/auth/password', [
        'current_password' => 'bad', 'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
    ])->assertUnprocessable();

    $this->actingAs($owner)->putJson('/api/v1/auth/password', [
        'current_password' => 'secret123', 'password' => 'nouveau123', 'password_confirmation' => 'nouveau123',
    ])->assertNoContent();

    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->postJson('/api/v1/auth/login', ['identifier' => $owner->email, 'password' => 'nouveau123'])->assertNoContent();
});
