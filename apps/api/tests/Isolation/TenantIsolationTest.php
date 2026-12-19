<?php

declare(strict_types=1);

/*
| Suite d'isolation multi-tenant : un employé de l'entreprise A ne doit jamais lire,
| modifier ni référencer une donnée de l'entreprise B, par l'API comme en base.
| Cette suite bloque la CI. Toute nouvelle route métier doit y être couverte.
*/

use App\Core\Tenancy\TenantContext;
use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceOption;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Actions\CreateOrder;
use App\Modules\Orders\Models\Order;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\Role;
use App\Modules\Staff\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\Companies;

/** Paramètres de route métier => fabrique d'une ressource de l'entreprise B. */
function isolationFixtures(): array
{
    return [
        'user' => fn (array $b) => Companies::employee($b['tenant'], 'cashier', [$b['agency']])->public_id,
        'agency' => fn (array $b) => $b['agency']->public_id,
        'role' => fn (array $b) => Companies::within($b['tenant'], fn () => Role::query()->where('name', 'cashier')->value('public_id')),
        'customer' => fn (array $b) => Companies::within($b['tenant'], fn () => Customer::query()->create([
            'full_name' => 'Client Beta', 'phone' => '+221770000'.random_int(100, 999),
        ])->public_id),
        'article_type' => fn (array $b) => Companies::within($b['tenant'], fn () => ArticleType::query()->create(['name' => 'Article '.Str::random(6)])->public_id),
        'service' => fn (array $b) => Companies::within($b['tenant'], fn () => Service::query()->create(['name' => 'Service '.Str::random(6)])->public_id),
        'service_option' => fn (array $b) => Companies::within($b['tenant'], fn () => ServiceOption::query()->create([
            'name' => 'Option '.Str::random(6), 'pricing' => 'fixed', 'amount' => 500,
        ])->public_id),
        'order' => fn (array $b) => isolationOrder($b)->public_id,
    ];
}

/** Commande réelle de l'entreprise B, passée par l'action de réception. */
function isolationOrder(array $b, string $customerName = 'Client Commande Beta'): Order
{
    return Companies::within($b['tenant'], function () use ($b, $customerName) {
        $article = ArticleType::query()->create(['name' => 'Article '.Str::random(6)]);
        $service = Service::query()->create(['name' => 'Service '.Str::random(6)]);
        DB::table('price_list_items')->insert([
            'tenant_id' => $b['tenant']->id, 'article_type_id' => $article->id, 'service_id' => $service->id, 'price' => 4321,
        ]);
        $customer = Customer::query()->create(['full_name' => $customerName, 'phone' => '+221778'.random_int(100000, 999999)]);

        return app(CreateOrder::class)($b['owner'], $b['agency'], $customer, ['lines' => [
            ['article_type_id' => $article->public_id, 'service_id' => $service->public_id, 'quantity' => 1],
        ]]);
    });
}

/** @return list<Route> */
function tenantRoutes(): array
{
    return collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route) => in_array('tenant', $route->gatherMiddleware(), true))
        ->values()
        ->all();
}

beforeEach(function () {
    $this->a = Companies::create('Pressing Alpha', 'ALP');
    $this->b = Companies::create('Pressing Beta', 'BET');
});

it('covers every tenant route parameter with an isolation fixture', function () {
    $fixtures = isolationFixtures();

    foreach (tenantRoutes() as $route) {
        foreach ($route->parameterNames() as $parameter) {
            expect(array_key_exists($parameter, $fixtures))
                ->toBeTrue("La route {$route->uri()} utilise {{$parameter}} sans test d'isolation.");
        }
    }
});

it('answers 404 when a user targets another company\'s resource on any route', function () {
    $fixtures = isolationFixtures();
    $checked = 0;

    foreach (tenantRoutes() as $route) {
        if ($route->parameterNames() === []) {
            continue;
        }

        $uri = '/'.$route->uri();
        foreach ($route->parameterNames() as $parameter) {
            $uri = str_replace("{{$parameter}}", $fixtures[$parameter]($this->b), $uri);
        }

        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $this->actingAs($this->a['owner'])
                ->json($method, $uri, ['name' => 'Intrusion', 'label' => 'Intrusion', 'permissions' => []])
                ->assertNotFound();
            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(5);
});

it('never lists another company\'s data', function () {
    $bUser = Companies::employee($this->b['tenant'], 'cashier', [$this->b['agency']], ['name' => 'Employé Beta']);
    $bCatalog = Companies::within($this->b['tenant'], function () {
        $article = ArticleType::query()->create(['name' => 'Grand boubou Beta']);
        $service = Service::query()->create(['name' => 'Nettoyage Beta']);
        DB::table('price_list_items')->insert([
            'tenant_id' => $this->b['tenant']->id, 'article_type_id' => $article->id, 'service_id' => $service->id, 'price' => 987654,
        ]);

        return [
            Customer::query()->create(['full_name' => 'Cliente Beta', 'phone' => '+221779998877'])->public_id,
            $article->public_id, $service->public_id,
        ];
    });
    $bOrder = isolationOrder($this->b, 'Cliente Commande Beta');
    $secrets = [
        $bOrder->public_id, $bOrder->number, $bOrder->tracking_token, 'Cliente Commande Beta',
        $this->b['tenant']->public_id, $this->b['agency']->public_id, $this->b['owner']->public_id,
        $this->b['owner']->email, $bUser->public_id, 'Pressing Beta', 'BET',
        ...$bCatalog, 'Cliente Beta', '779998877', 'Grand boubou Beta', 'Nettoyage Beta', '987654',
    ];

    foreach (tenantRoutes() as $route) {
        if ($route->parameterNames() !== [] || ! in_array('GET', $route->methods(), true)) {
            continue;
        }

        $content = $this->actingAs($this->a['owner'])->getJson('/'.$route->uri())->assertOk()->getContent();
        foreach ($secrets as $secret) {
            expect($content)->not->toContain($secret);
        }
    }
});

it('rejects references to another company in request bodies', function () {
    $bRole = Companies::within($this->b['tenant'], fn () => Role::query()->where('name', 'cashier')->value('public_id'));
    $aRole = Companies::within($this->a['tenant'], fn () => Role::query()->where('name', 'cashier')->value('public_id'));

    $this->actingAs($this->a['owner'])->postJson('/api/v1/users', [
        'name' => 'Intrus', 'email' => 'intrus@example.test', 'password' => 'motdepasse1',
        'role_ids' => [$bRole], 'agency_ids' => [$this->a['agency']->public_id],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['role_ids.0']]);

    $this->actingAs($this->a['owner'])->postJson('/api/v1/users', [
        'name' => 'Intrus', 'email' => 'intrus@example.test', 'password' => 'motdepasse1',
        'role_ids' => [$aRole], 'agency_ids' => [$this->b['agency']->public_id],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['agency_ids.0']]);
});

it('rejects catalog references to another company when setting prices', function () {
    [$bArticle, $bService] = Companies::within($this->b['tenant'], fn () => [
        ArticleType::query()->create(['name' => 'Chemise'])->public_id,
        Service::query()->create(['name' => 'Lavage'])->public_id,
    ]);
    [$aArticle, $aService] = Companies::within($this->a['tenant'], fn () => [
        ArticleType::query()->create(['name' => 'Chemise'])->public_id,
        Service::query()->create(['name' => 'Lavage'])->public_id,
    ]);

    $this->actingAs($this->a['owner'])->putJson('/api/v1/price-list', [
        'prices' => [['article_type_id' => $bArticle, 'service_id' => $aService, 'price' => 1000]],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['prices.0.article_type_id']]);

    $this->actingAs($this->a['owner'])->putJson('/api/v1/price-list', [
        'prices' => [['article_type_id' => $aArticle, 'service_id' => $bService, 'price' => 1000]],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['prices.0.service_id']]);

    $this->actingAs($this->a['owner'])->putJson('/api/v1/price-list', [
        'agency_id' => $this->b['agency']->public_id,
        'prices' => [['article_type_id' => $aArticle, 'service_id' => $aService, 'price' => 1000]],
    ])->assertUnprocessable()->assertJsonStructure(['errors' => ['agency_id']]);

    expect(Companies::within($this->b['tenant'], fn () => DB::table('price_list_items')->count()))->toBe(0);
});

it('rejects references to another company when taking an order', function () {
    [$bCustomer, $bArticle, $bService] = Companies::within($this->b['tenant'], fn () => [
        Customer::query()->create(['full_name' => 'Cliente Beta', 'phone' => '+221770001122'])->public_id,
        ArticleType::query()->create(['name' => 'Chemise'])->public_id,
        Service::query()->create(['name' => 'Lavage'])->public_id,
    ]);
    [$aCustomer, $aArticle, $aService] = Companies::within($this->a['tenant'], fn () => [
        Customer::query()->create(['full_name' => 'Client Alpha', 'phone' => '+221770003344'])->public_id,
        ArticleType::query()->create(['name' => 'Chemise'])->public_id,
        Service::query()->create(['name' => 'Lavage'])->public_id,
    ]);
    $order = fn (array $overrides) => $this->actingAs($this->a['owner'])->postJson('/api/v1/orders', [
        'agency_id' => $this->a['agency']->public_id,
        'customer_id' => $aCustomer,
        'lines' => [['article_type_id' => $aArticle, 'service_id' => $aService, 'quantity' => 1]],
        ...$overrides,
    ]);

    $order(['agency_id' => $this->b['agency']->public_id])->assertUnprocessable()->assertJsonStructure(['errors' => ['agency_id']]);
    $order(['customer_id' => $bCustomer])->assertUnprocessable()->assertJsonStructure(['errors' => ['customer_id']]);
    $order(['lines' => [['article_type_id' => $bArticle, 'service_id' => $aService, 'quantity' => 1]]])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['lines.0.article_type_id']]);
    $order(['lines' => [['article_type_id' => $aArticle, 'service_id' => $bService, 'quantity' => 1]]])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['lines.0.service_id']]);

    expect(Companies::within($this->b['tenant'], fn () => DB::table('orders')->count()))->toBe(0);
});

it('ignores any tenant_id sent by the client', function () {
    $id = $this->actingAs($this->a['owner'])->postJson('/api/v1/agencies', [
        'code' => 'INJ', 'name' => 'Injection', 'tenant_id' => $this->b['tenant']->id,
    ])->assertCreated()->json('data.id');

    $agency = app(TenantContext::class)->bypass(fn () => Agency::query()->where('public_id', $id)->first());
    expect($agency->tenant_id)->toBe($this->a['tenant']->id);
});

it('fails closed: Eloquent returns nothing without a tenant context', function () {
    expect(Agency::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

it('filters raw SQL through PostgreSQL row level security', function () {
    // Sans contexte : aucune ligne, même en SQL brut.
    expect(DB::table('users')->count())->toBe(0)
        ->and(DB::table('agencies')->count())->toBe(0);

    // Dans le contexte de A : uniquement les lignes de A.
    Companies::within($this->a['tenant'], function () {
        expect(DB::table('agencies')->pluck('code')->all())->toBe(['ALP'])
            ->and(DB::table('users')->pluck('tenant_id')->unique()->all())->toBe([$this->a['tenant']->id]);
    });
});

it('refuses at database level to write a row for another company', function () {
    Companies::within($this->a['tenant'], function () {
        expect(fn () => DB::transaction(fn () => DB::table('agencies')->insert([
            'tenant_id' => $this->b['tenant']->id, 'public_id' => (string) Str::uuid(),
            'code' => 'RLS', 'name' => 'Écriture interdite', 'is_active' => true,
        ])))->toThrow(QueryException::class, 'row-level security');
    });
});

it('refuses at database level to link records of two companies', function () {
    app(TenantContext::class)->bypass(function () {
        // Même avec le contournement RLS, la clé étrangère composite bloque le lien.
        expect(fn () => DB::transaction(fn () => DB::table('agency_user')->insert([
            'tenant_id' => $this->a['tenant']->id,
            'agency_id' => $this->b['agency']->id,
            'user_id' => $this->a['owner']->id,
        ])))->toThrow(QueryException::class, 'foreign key');
    });
});

it('refuses to create a model for another company than the context', function () {
    Companies::within($this->a['tenant'], function () {
        $agency = new Agency(['code' => 'XXX', 'name' => 'X']);
        $agency->forceFill(['tenant_id' => $this->b['tenant']->id]);
        expect(fn () => $agency->save())->toThrow(LogicException::class);
    });
});

it('connects with a database role that cannot bypass row level security', function () {
    $role = DB::selectOne('select rolsuper, rolbypassrls from pg_roles where rolname = current_user');

    expect($role->rolsuper)->toBeFalse('Le rôle PostgreSQL de l\'API ne doit pas être superutilisateur.')
        ->and($role->rolbypassrls)->toBeFalse('Le rôle PostgreSQL de l\'API ne doit pas contourner la RLS.');
});

it('grants permissions from the employee own roles, whichever company built the shared permission cache', function () {
    $registrar = app(PermissionRegistrar::class);
    $registrar->forgetCachedPermissions();

    // Le cache des permissions est partagé : ici il est construit pendant une requête de A.
    Companies::within($this->a['tenant'], fn () => $registrar->getPermissions());

    $this->actingAs($this->b['owner'])->getJson('/api/v1/customers')->assertOk();
    $this->actingAs($this->b['owner'])->getJson('/api/v1/article-types')->assertOk();
});
