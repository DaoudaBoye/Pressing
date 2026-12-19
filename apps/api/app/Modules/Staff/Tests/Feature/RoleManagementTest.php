<?php

declare(strict_types=1);

use App\Modules\Staff\Models\Role;
use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Rôles', 'ROL');
    $this->owner = $this->company['owner'];
});

it('lists default roles with their permissions', function () {
    $this->actingAs($this->owner)->getJson('/api/v1/roles')
        ->assertOk()
        ->assertJsonCount(8, 'data')
        ->assertJsonPath('data.0.name', 'owner')
        ->assertJsonPath('data.0.is_locked', true);

    $this->actingAs($this->owner)->getJson('/api/v1/permissions')
        ->assertOk()->assertJsonFragment(['name' => 'orders.create', 'group' => 'Commandes et production']);
});

it('creates, updates and deletes a custom role', function () {
    $id = $this->actingAs($this->owner)->postJson('/api/v1/roles', [
        'label' => 'Repasseur',
        'permissions' => ['orders.view', 'production.advance'],
    ])->assertCreated()->assertJsonPath('data.name', 'repasseur')->json('data.id');

    $this->actingAs($this->owner)->patchJson("/api/v1/roles/{$id}", [
        'label' => 'Repasseur senior',
        'permissions' => ['orders.view', 'production.advance', 'quality.check'],
    ])->assertOk()->assertJsonPath('data.label', 'Repasseur senior')->assertJsonCount(3, 'data.permissions');

    $this->actingAs($this->owner)->deleteJson("/api/v1/roles/{$id}")->assertNoContent();
});

it('protects the owner role and roles in use', function () {
    [$owner, $cashier] = Companies::within($this->company['tenant'], fn () => [
        Role::query()->where('name', 'owner')->first(),
        Role::query()->where('name', 'cashier')->first(),
    ]);
    Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);

    $this->actingAs($this->owner)->patchJson("/api/v1/roles/{$owner->public_id}", ['label' => 'X', 'permissions' => []])
        ->assertUnprocessable();
    $this->actingAs($this->owner)->deleteJson("/api/v1/roles/{$cashier->public_id}")
        ->assertUnprocessable();
});

it('refuses to grant permissions the actor does not have', function () {
    $manager = Companies::employee($this->company['tenant'], 'manager', [$this->company['agency']]);

    $this->actingAs($manager)->postJson('/api/v1/roles', [
        'label' => 'Abonnement',
        'permissions' => ['subscription.manage'],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['permissions']]);
});
