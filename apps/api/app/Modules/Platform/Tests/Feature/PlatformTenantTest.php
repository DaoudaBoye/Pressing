<?php

declare(strict_types=1);

use App\Modules\Platform\Domain\PlatformRole;
use App\Modules\Platform\Models\PlatformUser;
use Tests\Support\Companies;

function platformAdmin(PlatformRole $role = PlatformRole::SuperAdmin): PlatformUser
{
    return PlatformUser::query()->create([
        'name' => 'Admin '.$role->value,
        'email' => $role->value.'@plateforme.test',
        'password' => 'admin-secret-2026',
        'role' => $role,
        'is_active' => true,
    ]);
}

function tenantPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'name' => 'Pressing Teranga',
        'phone' => '33 800 11 22',
        'agency' => ['code' => 'TRG', 'name' => 'Agence Plateau'],
        'owner' => ['name' => 'Fatou Sarr', 'phone' => '77 000 11 22', 'password' => 'teranga2026'],
    ], $overrides);
}

it('logs platform admins in on a separate guard', function () {
    $admin = platformAdmin();

    $this->postJson('/api/v1/platform/auth/login', ['identifier' => $admin->email, 'password' => 'admin-secret-2026'])
        ->assertNoContent();
    $this->getJson('/api/v1/platform/auth/me')->assertOk()->assertJsonPath('role', 'super_admin');

    // Un administrateur SaaS n'est pas un employé de pressing.
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('opens a company with its agency, default roles and owner', function () {
    $this->actingAs(platformAdmin(), 'platform')
        ->postJson('/api/v1/platform/tenants', tenantPayload())
        ->assertCreated()
        ->assertJsonPath('data.name', 'Pressing Teranga')
        ->assertJsonPath('data.status', 'trialing')
        ->assertJsonPath('data.agencies_count', 1)
        ->assertJsonPath('data.users_count', 1);

    // Le propriétaire peut se connecter avec son téléphone.
    $this->app['auth']->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['identifier' => '770001122', 'password' => 'teranga2026'])->assertNoContent();
    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('company.name', 'Pressing Teranga')
        ->assertJsonPath('roles.0.name', 'owner')
        ->assertJsonPath('agencies.0.code', 'TRG');
});

it('lists and filters companies', function () {
    $admin = platformAdmin();
    $this->actingAs($admin, 'platform')->postJson('/api/v1/platform/tenants', tenantPayload())->assertCreated();
    $this->actingAs($admin, 'platform')->postJson('/api/v1/platform/tenants', tenantPayload([
        'name' => 'Lavage Express', 'owner' => ['phone' => '78 000 00 01'],
    ]))->assertCreated();

    $this->actingAs($admin, 'platform')->getJson('/api/v1/platform/tenants')->assertOk()->assertJsonCount(2, 'data');
    $this->actingAs($admin, 'platform')->getJson('/api/v1/platform/tenants?search=express')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Lavage Express');
});

it('suspends and reactivates a company with a reason', function () {
    $admin = platformAdmin();
    $id = $this->actingAs($admin, 'platform')->postJson('/api/v1/platform/tenants', tenantPayload())->json('data.id');

    $this->actingAs($admin, 'platform')->postJson("/api/v1/platform/tenants/{$id}/suspend", [])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['reason']]);
    $this->actingAs($admin, 'platform')->postJson("/api/v1/platform/tenants/{$id}/suspend", ['reason' => 'Impayé'])
        ->assertOk()->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.suspension_reason', 'Impayé');

    $this->app['auth']->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['identifier' => '770001122', 'password' => 'teranga2026'])->assertUnprocessable();

    $this->actingAs($admin, 'platform')->postJson("/api/v1/platform/tenants/{$id}/reactivate")
        ->assertOk()->assertJsonPath('data.status', 'trialing');
});

it('restricts company management to super administrators', function () {
    $support = platformAdmin(PlatformRole::Support);

    $this->actingAs($support, 'platform')->getJson('/api/v1/platform/tenants')->assertOk();
    $this->actingAs($support, 'platform')->postJson('/api/v1/platform/tenants', tenantPayload())->assertForbidden();
});

it('keeps pressing staff out of the platform console', function () {
    $company = Companies::create('Pressing', 'PRS');

    $this->actingAs($company['owner'])->getJson('/api/v1/platform/tenants')->assertUnauthorized();
});

it('creates platform admins from the command line only', function () {
    $this->artisan('platform:create-admin', [
        '--name' => 'Daouda', '--email' => 'ADMIN@pressing.sn', '--password' => 'court',
    ])->assertFailed();

    $this->artisan('platform:create-admin', [
        '--name' => 'Daouda', '--email' => 'ADMIN@pressing.sn', '--password' => 'un-long-mot-de-passe',
    ])->assertSuccessful();

    expect(PlatformUser::query()->where('email', 'admin@pressing.sn')->exists())->toBeTrue();
});
