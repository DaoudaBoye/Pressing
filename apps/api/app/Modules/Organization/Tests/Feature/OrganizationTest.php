<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Liberté', 'LIB');
    $this->owner = $this->company['owner'];
});

it('creates and updates agencies, never deletes them', function () {
    $id = $this->actingAs($this->owner)->postJson('/api/v1/agencies', [
        'code' => 'plt', 'name' => 'Point E', 'phone' => '33 820 00 00',
    ])->assertCreated()->assertJsonPath('data.code', 'PLT')->assertJsonPath('data.phone', '+221338200000')->json('data.id');

    $this->actingAs($this->owner)->patchJson("/api/v1/agencies/{$id}", ['is_active' => false])
        ->assertOk()->assertJsonPath('data.is_active', false);

    $this->actingAs($this->owner)->deleteJson("/api/v1/agencies/{$id}")->assertMethodNotAllowed();
});

it('refuses a duplicate agency code within the company only', function () {
    $this->actingAs($this->owner)->postJson('/api/v1/agencies', ['code' => 'LIB', 'name' => 'Doublon'])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['code']]);

    $other = Companies::create('Autre', 'AUT');
    $this->actingAs($other['owner'])->postJson('/api/v1/agencies', ['code' => 'LIB', 'name' => 'Même code ailleurs'])
        ->assertCreated();
});

it('shows only assigned agencies to staff without company-wide access', function () {
    $second = Companies::agency($this->company['tenant'], 'SEC', 'Seconde');
    $cashier = Companies::employee($this->company['tenant'], 'cashier', [$second]);

    $this->actingAs($cashier)->getJson('/api/v1/agencies')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'SEC');
    $this->actingAs($cashier)->getJson("/api/v1/agencies/{$this->company['agency']->public_id}")->assertForbidden();
    $this->actingAs($cashier)->postJson('/api/v1/agencies', ['code' => 'NEW', 'name' => 'Nouvelle'])->assertForbidden();
});

it('updates company information with the right permission', function () {
    $this->actingAs($this->owner)->patchJson('/api/v1/company', ['name' => 'Pressing Liberté 6', 'tax_id' => '0123456 2G3'])
        ->assertOk()->assertJsonPath('data.name', 'Pressing Liberté 6');

    $cashier = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);
    $this->actingAs($cashier)->patchJson('/api/v1/company', ['name' => 'Piraté'])->assertForbidden();
    $this->actingAs($cashier)->getJson('/api/v1/company')->assertOk()->assertJsonPath('data.name', 'Pressing Liberté 6');
});

it('records an append-only audit trail', function () {
    $this->actingAs($this->owner)->postJson('/api/v1/agencies', ['code' => 'AUD', 'name' => 'Audit']);

    $this->actingAs($this->owner)->getJson('/api/v1/audit-logs?action=agency.')
        ->assertOk()->assertJsonPath('data.0.action', 'agency.created')
        ->assertJsonPath('data.0.actor.name', $this->owner->name);

    expect(fn () => Companies::within($this->company['tenant'], fn () => DB::transaction(fn () => DB::table('audit_logs')->delete())))
        ->toThrow(QueryException::class, 'ajout seul');
});
