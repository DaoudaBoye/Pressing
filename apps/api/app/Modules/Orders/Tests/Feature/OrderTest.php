<?php

declare(strict_types=1);

use App\Core\Audit\AuditLog;
use App\Modules\Orders\Domain\OrderNumbers;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\Role;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Commandes', 'PLT');
    $this->owner = $this->company['owner'];
    $this->agency = $this->company['agency']->public_id;

    $post = fn (string $path, array $data) => $this->actingAs($this->owner)->postJson("/api/v1/{$path}", $data)->assertCreated()->json('data.id');
    $this->boubou = $post('article-types', ['name' => 'Grand boubou']);
    $this->shirt = $post('article-types', ['name' => 'Chemise']);
    $this->wash = $post('services', ['name' => 'Lavage et repassage', 'default_turnaround_hours' => 48]);
    $this->dry = $post('services', ['name' => 'Nettoyage à sec', 'default_turnaround_hours' => 72]);
    $this->express = $post('service-options', ['name' => 'Express', 'pricing' => 'percent', 'amount' => 50]);
    $this->stain = $post('service-options', ['name' => 'Détachage', 'pricing' => 'fixed', 'amount' => 500]);
    $this->customer = $post('customers', ['full_name' => 'Aminata Diallo', 'phone' => '77 123 45 67']);

    $this->actingAs($this->owner)->putJson('/api/v1/price-list', ['prices' => [
        ['article_type_id' => $this->boubou, 'service_id' => $this->wash, 'price' => 3500],
        ['article_type_id' => $this->shirt, 'service_id' => $this->wash, 'price' => 1000],
        ['article_type_id' => $this->boubou, 'service_id' => $this->dry, 'price' => null],
    ]])->assertOk();
});

function orderPayload(object $test, array $overrides = []): array
{
    return [
        'agency_id' => $test->agency,
        'customer_id' => $test->customer,
        'lines' => [
            ['article_type_id' => $test->boubou, 'service_id' => $test->wash, 'quantity' => 1, 'option_ids' => [$test->express, $test->stain], 'notes' => 'Bleu, tache de sauce'],
            ['article_type_id' => $test->shirt, 'service_id' => $test->wash, 'quantity' => 3],
        ],
        ...$overrides,
    ];
}

it('takes an order at the counter with server-side prices, a number and one tag per piece', function () {
    $payload = orderPayload($this);
    $payload['lines'][0]['unit_price'] = 1; // ignoré : seul le serveur fixe les prix
    $payload['total'] = 1;

    $order = $this->actingAs($this->owner)->postJson('/api/v1/orders', $payload)->assertCreated()->json('data');

    // Boubou 3 500 + express 50 % (1 750) + détachage 500 = 5 750 ; chemises 3 × 1 000.
    expect($order['number'])->toBe('PLT-00001')
        ->and($order['status'])->toBe('received')
        ->and($order['lines'][0]['unit_price'])->toBe(3500)
        ->and($order['lines'][0]['options_amount'])->toBe(2250)
        ->and($order['lines'][0]['line_total'])->toBe(5750)
        ->and($order['lines'][0]['notes'])->toBe('Bleu, tache de sauce')
        ->and($order['lines'][1]['line_total'])->toBe(3000)
        ->and($order['subtotal'])->toBe(8750)
        ->and($order['total'])->toBe(8750)
        ->and($order['pieces'])->toBe(4)
        ->and(collect($order['lines'])->flatMap(fn ($l) => array_column($l['items'], 'code'))->all())
        ->toBe(['PLT-00001-01', 'PLT-00001-02', 'PLT-00001-03', 'PLT-00001-04'])
        ->and($order['tracking_path'])->toMatch('#^/suivi/[A-Za-z0-9]{40}$#')
        ->and($order['created_by'])->toBe($this->owner->name)
        ->and($order['can']['cancel'])->toBeTrue();

    // Retrait par défaut : délai le plus long (48 h), à 18 h.
    expect(str_ends_with(substr($order['promised_at'], 0, 19), '18:00:00'))->toBeTrue();

    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this))
        ->assertCreated()->assertJsonPath('data.number', 'PLT-00002');

    Companies::within($this->company['tenant'], function () {
        $log = AuditLog::query()->where('action', 'order.created')->oldest('id')->firstOrFail();
        expect($log->changes)->toMatchArray(['number' => 'PLT-00001', 'pieces' => 4, 'total' => 8750]);
    });
});

it('applies the agency price list and quotes before saving', function () {
    $this->actingAs($this->owner)->putJson('/api/v1/price-list', [
        'agency_id' => $this->agency,
        'prices' => [['article_type_id' => $this->shirt, 'service_id' => $this->wash, 'price' => 1200]],
    ])->assertOk();

    $this->actingAs($this->owner)->postJson('/api/v1/orders/quote', orderPayload($this, ['discount_amount' => 750]))
        ->assertOk()
        ->assertJsonPath('data.lines.1.unit_price', 1200)
        ->assertJsonPath('data.subtotal', 9350)
        ->assertJsonPath('data.total', 8600);

    expect(Companies::within($this->company['tenant'], fn () => DB::table('orders')->count()))->toBe(0);
});

it('refuses a service with no price, an inactive article and a discount above the total', function () {
    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, ['lines' => [
        ['article_type_id' => $this->boubou, 'service_id' => $this->dry, 'quantity' => 1],
    ]]))->assertUnprocessable()->assertJsonPath('errors', ['lines.0.service_id' => ['Aucun prix pour « Grand boubou · Nettoyage à sec » dans cette agence.']]);

    $this->actingAs($this->owner)->patchJson("/api/v1/article-types/{$this->shirt}", ['is_active' => false])->assertOk();
    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this))
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['lines.1.article_type_id']]);

    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, [
        'lines' => [['article_type_id' => $this->boubou, 'service_id' => $this->wash, 'quantity' => 1]],
        'discount_amount' => 4000, 'discount_reason' => 'Fidélité',
    ]))->assertUnprocessable()->assertJsonPath('errors.discount_amount.0', 'La remise ne peut pas dépasser le montant de la commande.');

    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, ['lines' => []]))
        ->assertUnprocessable()->assertJsonPath('errors.lines.0', 'Ajoutez au moins un article.');
});

it('requires the discount permission and a reason for any discount', function () {
    $role = $this->actingAs($this->owner)->postJson('/api/v1/roles', [
        'label' => 'Réception seule', 'permissions' => ['orders.view', 'orders.create'],
    ])->assertCreated()->json('data.id');
    $clerk = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);
    Companies::within($this->company['tenant'], fn () => $clerk->syncRoles([Role::query()->where('public_id', $role)->firstOrFail()]));

    $this->actingAs($clerk)->postJson('/api/v1/orders', orderPayload($this, ['discount_amount' => 500, 'discount_reason' => 'Geste']))
        ->assertUnprocessable()->assertJsonPath('errors.discount_amount.0', 'Vous n\'avez pas le droit d\'accorder une remise.');

    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, ['discount_amount' => 500]))
        ->assertUnprocessable()->assertJsonPath('errors.discount_reason.0', 'Indiquez le motif de la remise.');

    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, ['discount_amount' => 500, 'discount_reason' => 'Client fidèle']))
        ->assertCreated()->assertJsonPath('data.total', 8250)->assertJsonPath('data.discount_reason', 'Client fidèle');
});

it('keeps employees to the orders of their own agencies', function () {
    $almadies = $this->actingAs($this->owner)->postJson('/api/v1/agencies', ['code' => 'ALM', 'name' => 'Almadies'])->assertCreated()->json('data.id');
    $cashier = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);
    $other = $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, ['agency_id' => $almadies]))
        ->assertCreated()->assertJsonPath('data.number', 'ALM-00001')->json('data.id');
    $own = $this->actingAs($cashier)->postJson('/api/v1/orders', orderPayload($this))->assertCreated()->json('data.id');

    $this->actingAs($cashier)->postJson('/api/v1/orders', orderPayload($this, ['agency_id' => $almadies]))
        ->assertUnprocessable()->assertJsonPath('errors.agency_id.0', 'Vous ne pouvez pas prendre de commande pour cette agence.');
    expect($this->actingAs($cashier)->getJson('/api/v1/orders')->assertOk()->json('data.*.id'))->toBe([$own]);
    $this->actingAs($cashier)->getJson("/api/v1/orders/{$other}")->assertForbidden();
    expect($this->actingAs($this->owner)->getJson('/api/v1/orders')->json('data.*.id'))->toBe([$own, $other]);

    // Un agent de production ne prend pas de commande.
    $agent = Companies::employee($this->company['tenant'], 'production_agent', [$this->company['agency']]);
    $this->actingAs($agent)->postJson('/api/v1/orders', orderPayload($this))->assertForbidden();
});

it('finds orders by number, customer name or phone digits, and by status', function () {
    $first = $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this))->json('data.id');
    $bob = $this->actingAs($this->owner)->postJson('/api/v1/customers', ['full_name' => 'Moussa Sow', 'phone' => '76 555 44 33'])->json('data.id');
    $second = $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this, ['customer_id' => $bob]))->json('data.id');

    $search = fn (string $query) => $this->actingAs($this->owner)->getJson('/api/v1/orders?'.$query)->assertOk()->json('data.*.id');
    expect($search('search=00002'))->toBe([$second])
        ->and($search('search=diallo'))->toBe([$first])
        ->and($search('search=55 44'))->toBe([$second])
        ->and($search('status=cancelled'))->toBe([])
        ->and($search("customer={$bob}"))->toBe([$second]);
});

it('cancels an untouched order with a reason, keeps it, and freezes its lines', function () {
    $order = $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this))->json('data.id');
    $cashier = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);

    $this->actingAs($cashier)->postJson("/api/v1/orders/{$order}/cancel", ['reason' => 'Erreur de saisie'])->assertForbidden();
    $this->actingAs($this->owner)->postJson("/api/v1/orders/{$order}/cancel", [])->assertUnprocessable();
    $this->actingAs($this->owner)->postJson("/api/v1/orders/{$order}/cancel", ['reason' => 'Client parti avec ses habits'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.cancel_reason', 'Client parti avec ses habits')
        ->assertJsonPath('data.cancelled_by', $this->owner->name)
        ->assertJsonPath('data.lines.0.items.0.status', 'cancelled')
        ->assertJsonPath('data.can.cancel', false);
    $this->actingAs($this->owner)->postJson("/api/v1/orders/{$order}/cancel", ['reason' => 'Encore'])
        ->assertUnprocessable()->assertJsonPath('errors.reason.0', 'Une commande « Annulée » ne peut plus être annulée.');

    Companies::within($this->company['tenant'], function () {
        expect(AuditLog::query()->where('action', 'order.cancelled')->count())->toBe(1);
        expect(fn () => DB::transaction(fn () => DB::table('order_lines')->update(['unit_price' => 1])))
            ->toThrow(QueryException::class);
        expect(fn () => DB::transaction(fn () => DB::table('order_lines')->delete()))
            ->toThrow(QueryException::class);
    });
});

it('shows a public tracking page without any personal data', function () {
    $path = $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this))->json('data.tracking_path');
    $token = substr($path, strlen('/suivi/'));
    auth()->forgetGuards();

    $response = $this->getJson("/api/v1/track/{$token}")->assertOk()
        ->assertJsonPath('data.number', 'PLT-00001')
        ->assertJsonPath('data.status_label', 'Reçue')
        ->assertJsonPath('data.company', 'Pressing Commandes')
        ->assertJsonPath('data.pieces', 4);
    expect($response->getContent())->not->toContain('Aminata')->not->toContain('771234567');

    $this->getJson('/api/v1/track/'.str_repeat('a', 40))->assertNotFound();
    $this->getJson('/api/v1/track/abc')->assertNotFound();
});

it('numbers orders atomically per agency', function () {
    $agency = Companies::within($this->company['tenant'], fn () => Agency::query()->firstOrFail());
    $numbers = Companies::within($this->company['tenant'], fn () => [
        app(OrderNumbers::class)->next($agency),
        app(OrderNumbers::class)->next($agency),
    ]);
    expect($numbers)->toBe(['PLT-00001', 'PLT-00002']);
});

it('prices laundry by weight: price per kilo × weighed grams, one tag per bag', function () {
    $laundry = $this->actingAs($this->owner)->postJson('/api/v1/article-types', [
        'name' => 'Linge au kilo', 'category' => 'Au kilo', 'pricing_unit' => 'kg',
    ])->assertCreated()->assertJsonPath('data.pricing_unit_label', 'Au kilo')->json('data.id');
    $this->actingAs($this->owner)->putJson('/api/v1/price-list', ['prices' => [
        ['article_type_id' => $laundry, 'service_id' => $this->wash, 'price' => 700],
    ]])->assertOk();

    $line = fn (array $extra) => orderPayload($this, ['lines' => [
        ['article_type_id' => $laundry, 'service_id' => $this->wash, 'quantity' => 5, ...$extra],
    ]]);

    $this->actingAs($this->owner)->postJson('/api/v1/orders', $line([]))
        ->assertUnprocessable()->assertJsonPath('errors', ['lines.0.weight_grams' => ['Indiquez le poids pesé pour « Linge au kilo ».']]);

    // 3,5 kg × 700 = 2 450 ; express 50 % du sac = 1 225 ; une seule étiquette (le sac), quantité ignorée.
    $order = $this->actingAs($this->owner)->postJson('/api/v1/orders', $line(['weight_grams' => 3500, 'option_ids' => [$this->express]]))
        ->assertCreated()->json('data');
    expect($order['lines'][0])->toMatchArray([
        'pricing_unit' => 'kg', 'weight_grams' => 3500, 'quantity' => 1,
        'unit_price' => 700, 'options_amount' => 1225, 'line_total' => 3675,
    ])->and($order['pieces'])->toBe(1)->and($order['total'])->toBe(3675);

    // Arrondi au franc supérieur : 1,234 kg × 700 = 863,8 → 864.
    $this->actingAs($this->owner)->postJson('/api/v1/orders/quote', $line(['weight_grams' => 1234]))
        ->assertOk()->assertJsonPath('data.lines.0.line_total', 864);
});

it('keeps per-kilo line amounts consistent at database level', function () {
    $this->actingAs($this->owner)->postJson('/api/v1/orders', orderPayload($this))->assertCreated();

    Companies::within($this->company['tenant'], function () {
        $line = DB::table('order_lines')->first();
        expect(fn () => DB::transaction(fn () => DB::table('order_lines')->insert([
            ...collect((array) $line)->except(['id', 'created_at'])->all(),
            'pricing_unit' => 'kg', 'quantity' => 1, 'weight_grams' => 2000, 'unit_price' => 700, 'options_amount' => 0, 'line_total' => 1,
        ])))->toThrow(QueryException::class, 'order_lines_total_check');
    });
});
