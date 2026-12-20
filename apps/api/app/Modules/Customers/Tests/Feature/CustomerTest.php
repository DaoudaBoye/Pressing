<?php

declare(strict_types=1);

use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Clients', 'CLI');
    $this->owner = $this->company['owner'];
    $this->cashier = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);
});

it('creates a customer from a local phone number, unique per company', function () {
    $this->actingAs($this->cashier)->postJson('/api/v1/customers', [
        'full_name' => 'Aminata Diallo', 'phone' => '77 123 45 67',
    ])->assertCreated()
        ->assertJsonPath('data.phone', '+221771234567')
        ->assertJsonPath('data.type', 'individual')
        ->assertJsonPath('data.type_label', 'Particulier');

    $this->actingAs($this->cashier)->postJson('/api/v1/customers', [
        'full_name' => 'Doublon', 'phone' => '+221771234567',
    ])->assertUnprocessable()->assertJsonPath('errors.phone.0', 'Un client avec ce numéro existe déjà.');

    $other = Companies::create('Autre pressing', 'AUT');
    $this->actingAs($other['owner'])->postJson('/api/v1/customers', [
        'full_name' => 'Aminata Diallo', 'phone' => '771234567',
    ])->assertCreated();
});

it('finds customers by name or by a fragment of their number', function () {
    foreach ([['Moussa Ndiaye', '+221770001122'], ['Awa Sarr', '+221781234567'], ['Ibrahima Fall', '+221765550000']] as [$name, $phone]) {
        $this->actingAs($this->cashier)->postJson('/api/v1/customers', ['full_name' => $name, 'phone' => $phone])->assertCreated();
    }

    $this->actingAs($this->cashier)->getJson('/api/v1/customers?search=sarr')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.full_name', 'Awa Sarr');
    $this->actingAs($this->cashier)->getJson('/api/v1/customers?search=1122')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.full_name', 'Moussa Ndiaye');
    $this->actingAs($this->cashier)->getJson('/api/v1/customers?search=76 555')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.full_name', 'Ibrahima Fall');
});

it('archives and restores customers instead of deleting them', function () {
    $id = $this->actingAs($this->cashier)->postJson('/api/v1/customers', [
        'full_name' => 'Client Archivé', 'phone' => '+221770009999',
    ])->json('data.id');

    $this->actingAs($this->cashier)->postJson("/api/v1/customers/{$id}/archive")->assertOk()->assertJsonPath('data.id', $id);
    $this->actingAs($this->cashier)->getJson('/api/v1/customers')->assertJsonCount(0, 'data');
    $this->actingAs($this->cashier)->getJson('/api/v1/customers?archived=1')->assertJsonCount(1, 'data');

    $this->actingAs($this->cashier)->postJson("/api/v1/customers/{$id}/restore")->assertOk()->assertJsonPath('data.archived_at', null);
    $this->actingAs($this->cashier)->deleteJson("/api/v1/customers/{$id}")->assertMethodNotAllowed();

    $this->actingAs($this->owner)->getJson('/api/v1/audit-logs?action=customer.')
        ->assertOk()->assertJsonCount(3, 'data');
});

it('lets read-only roles see customers but not change them', function () {
    $driver = Companies::employee($this->company['tenant'], 'driver', [$this->company['agency']]);
    $production = Companies::employee($this->company['tenant'], 'production_agent', [$this->company['agency']]);

    $this->actingAs($driver)->getJson('/api/v1/customers')->assertOk();
    $this->actingAs($driver)->postJson('/api/v1/customers', ['full_name' => 'X', 'phone' => '+221770000001'])->assertForbidden();
    $this->actingAs($production)->getJson('/api/v1/customers')->assertForbidden();
});
