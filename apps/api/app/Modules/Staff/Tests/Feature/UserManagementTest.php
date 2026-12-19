<?php

declare(strict_types=1);

use App\Core\Audit\AuditLog;
use App\Modules\Staff\Models\Role;
use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Médina', 'MED');
    $this->tenant = $this->company['tenant'];
    $this->owner = $this->company['owner'];
    $this->agency = $this->company['agency'];
    $this->roles = Companies::within($this->tenant, fn () => Role::query()->pluck('public_id', 'name'));
});

it('creates an employee with roles and agencies, and audits it', function () {
    $response = $this->actingAs($this->owner)->postJson('/api/v1/users', [
        'name' => 'Awa Diop',
        'phone' => '76 555 44 33',
        'password' => 'caisse2026',
        'role_ids' => [$this->roles['cashier']],
        'agency_ids' => [$this->agency->public_id],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Awa Diop')
        ->assertJsonPath('data.phone', '+221765554433')
        ->assertJsonPath('data.roles.0.name', 'cashier')
        ->assertJsonPath('data.agencies.0.code', 'MED')
        ->assertJsonMissingPath('data.password');

    $log = Companies::within($this->tenant, fn () => AuditLog::query()->where('action', 'user.created')->first());
    expect($log)->not->toBeNull()
        ->and($log->actor_name)->toBe($this->owner->name)
        ->and($log->changes)->not->toHaveKey('password');
});

it('validates identifiers and refuses a login already used in another company', function () {
    $other = Companies::create('Autre Pressing', 'AUT');

    $this->actingAs($this->owner)->postJson('/api/v1/users', [
        'name' => 'Doublon',
        'email' => strtoupper($other['owner']->email),
        'password' => 'motdepasse1',
        'role_ids' => [$this->roles['cashier']],
        'agency_ids' => [$this->agency->public_id],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['email']]);

    $this->actingAs($this->owner)->postJson('/api/v1/users', ['name' => 'Sans identifiant', 'password' => 'abc'])
        ->assertUnprocessable()
        ->assertJsonStructure(['errors' => ['email', 'phone', 'password', 'role_ids', 'agency_ids']]);
});

it('prevents privilege escalation when assigning roles', function () {
    $manager = Companies::employee($this->tenant, 'agency_manager', [$this->agency]);

    $this->actingAs($manager)->postJson('/api/v1/users', [
        'name' => 'Faux propriétaire',
        'email' => 'escalade@example.test',
        'password' => 'motdepasse1',
        'role_ids' => [$this->roles['owner']],
        'agency_ids' => [$this->agency->public_id],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['role_ids']]);

    $this->actingAs($manager)->postJson('/api/v1/users', [
        'name' => 'Caissier',
        'email' => 'caissier@example.test',
        'password' => 'motdepasse1',
        'role_ids' => [$this->roles['cashier']],
        'agency_ids' => [$this->agency->public_id],
    ])->assertCreated();
});

it('limits an agency manager to the staff and agencies they share', function () {
    $second = Companies::agency($this->tenant, 'PAR', 'Parcelles');
    $manager = Companies::employee($this->tenant, 'agency_manager', [$this->agency]);
    $colleague = Companies::employee($this->tenant, 'cashier', [$this->agency]);
    $stranger = Companies::employee($this->tenant, 'cashier', [$second]);

    $ids = collect($this->actingAs($manager)->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($manager->public_id, $colleague->public_id)->not->toContain($stranger->public_id);

    $this->actingAs($manager)->getJson("/api/v1/users/{$stranger->public_id}")->assertForbidden();
    $this->actingAs($manager)->postJson('/api/v1/users', [
        'name' => 'Hors agence',
        'email' => 'hors@example.test',
        'password' => 'motdepasse1',
        'role_ids' => [$this->roles['cashier']],
        'agency_ids' => [$second->public_id],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['agency_ids']]);
});

it('filters the staff list', function () {
    Companies::employee($this->tenant, 'cashier', [$this->agency], ['name' => 'Moussa Fall']);
    Companies::employee($this->tenant, 'driver', [$this->agency], ['name' => 'Ibrahima Ndiaye']);

    $this->actingAs($this->owner)->getJson('/api/v1/users?search=mous')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Moussa Fall');
    $this->actingAs($this->owner)->getJson('/api/v1/users?role=driver')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Ibrahima Ndiaye');
});

it('deactivates and reactivates an employee, who then cannot use the API', function () {
    $cashier = Companies::employee($this->tenant, 'cashier', [$this->agency]);

    $this->actingAs($this->owner)->postJson("/api/v1/users/{$cashier->public_id}/deactivate")
        ->assertOk()->assertJsonPath('data.is_active', false);
    $this->actingAs(Companies::within($this->tenant, fn () => $cashier->fresh()))->getJson('/api/v1/auth/me')->assertForbidden();

    $this->actingAs($this->owner)->postJson("/api/v1/users/{$cashier->public_id}/activate")
        ->assertOk()->assertJsonPath('data.is_active', true);
});

it('keeps at least one active owner', function () {
    $this->actingAs($this->owner)->postJson("/api/v1/users/{$this->owner->public_id}/deactivate")
        ->assertUnprocessable();

    $this->actingAs($this->owner)->patchJson("/api/v1/users/{$this->owner->public_id}", [
        'role_ids' => [$this->roles['manager']],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['role_ids']]);
});

it('forbids staff management without permission', function () {
    $cashier = Companies::employee($this->tenant, 'cashier', [$this->agency]);

    $this->actingAs($cashier)->getJson('/api/v1/users')->assertForbidden();
    $this->actingAs($cashier)->postJson('/api/v1/users', [])->assertForbidden();
});
