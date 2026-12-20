<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\ImportStarterCatalog;
use App\Modules\Catalog\Domain\OptionPricing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Companies;

beforeEach(function () {
    $this->company = Companies::create('Pressing Catalogue', 'CAT');
    $this->owner = $this->company['owner'];
});

function catalogEntry(object $test, string $path, array $data): string
{
    return $test->actingAs($test->owner)->postJson("/api/v1/{$path}", $data)->assertCreated()->json('data.id');
}

it('manages articles, services and options, with case-insensitive unique names', function () {
    $article = catalogEntry($this, 'article-types', ['name' => 'Chemise', 'category' => 'Hauts']);
    $this->actingAs($this->owner)->postJson('/api/v1/article-types', ['name' => 'chemise'])
        ->assertUnprocessable()->assertJsonPath('errors.name.0', 'Ce nom est déjà utilisé.');
    $this->actingAs($this->owner)->patchJson("/api/v1/article-types/{$article}", ['is_active' => false])
        ->assertOk()->assertJsonPath('data.is_active', false);

    catalogEntry($this, 'services', ['name' => 'Nettoyage à sec', 'default_turnaround_hours' => 72]);
    $this->actingAs($this->owner)->postJson('/api/v1/service-options', ['name' => 'Express', 'pricing' => 'percent', 'amount' => 900])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['amount']]);
    catalogEntry($this, 'service-options', ['name' => 'Express', 'pricing' => 'percent', 'amount' => 50]);

    $this->actingAs($this->owner)->getJson('/api/v1/service-options')
        ->assertOk()->assertJsonPath('data.0.pricing_label', 'Pourcentage du prix');
});

it('computes option surcharges in whole francs', function () {
    expect(OptionPricing::Percent->surcharge(50, 1500))->toBe(750)
        ->and(OptionPricing::Percent->surcharge(33, 1000))->toBe(330)
        ->and(OptionPricing::Percent->surcharge(15, 1001))->toBe(151)
        ->and(OptionPricing::Fixed->surcharge(500, 1500))->toBe(500);
});

it('keeps every price change and applies agency overrides over company prices', function () {
    $shirt = catalogEntry($this, 'article-types', ['name' => 'Chemise']);
    $wash = catalogEntry($this, 'services', ['name' => 'Lavage et repassage', 'default_turnaround_hours' => 48]);
    $plateau = $this->company['agency']->public_id;

    $set = fn (array $price, ?string $agency = null) => $this->actingAs($this->owner)->putJson('/api/v1/price-list', [
        'agency_id' => $agency,
        'prices' => [['article_type_id' => $shirt, 'service_id' => $wash, ...$price]],
    ])->assertOk();

    $set(['price' => 1000])->assertJsonPath('data.0.price', 1000);
    $set(['price' => 1000]); // inchangé : aucune nouvelle ligne
    $set(['price' => 1200]);
    $set(['price' => 1500], $plateau)
        ->assertJsonPath('data.0.default_price', 1200)
        ->assertJsonPath('data.0.agency_price', 1500)
        ->assertJsonPath('data.0.price', 1500);

    $this->actingAs($this->owner)->getJson('/api/v1/price-list')->assertJsonPath('data.0.price', 1200);

    // Retour au tarif de l'entreprise pour l'agence.
    $set(['price' => null], $plateau)->assertJsonPath('data.0.agency_price', null)->assertJsonPath('data.0.price', 1200);

    $history = $this->actingAs($this->owner)->getJson("/api/v1/article-types/{$shirt}/price-history?service={$wash}")
        ->assertOk()->json('data');
    expect(array_column($history, 'price'))->toBe([null, 1500, 1200, 1000])
        ->and($history[0]['agency']['name'])->toBe('Agence principale')
        ->and($history[3]['author'])->toBe($this->owner->name);

    $this->actingAs($this->owner)->getJson('/api/v1/audit-logs?action=price.')->assertJsonCount(4, 'data');
});

it('never updates or deletes a price row in the database', function () {
    $shirt = catalogEntry($this, 'article-types', ['name' => 'Chemise']);
    $wash = catalogEntry($this, 'services', ['name' => 'Lavage', 'default_turnaround_hours' => 48]);
    $this->actingAs($this->owner)->putJson('/api/v1/price-list', [
        'prices' => [['article_type_id' => $shirt, 'service_id' => $wash, 'price' => 1000]],
    ])->assertOk();

    Companies::within($this->company['tenant'], function () {
        expect(fn () => DB::transaction(fn () => DB::table('price_list_items')->update(['price' => 1])))->toThrow(QueryException::class)
            ->and(fn () => DB::transaction(fn () => DB::table('price_list_items')->delete()))->toThrow(QueryException::class);
    });
});

it('restricts price changes to catalog managers and their own agencies', function () {
    $shirt = catalogEntry($this, 'article-types', ['name' => 'Chemise']);
    $wash = catalogEntry($this, 'services', ['name' => 'Lavage', 'default_turnaround_hours' => 48]);
    $other = Companies::agency($this->company['tenant'], 'ALM', 'Almadies');
    $cashier = Companies::employee($this->company['tenant'], 'cashier', [$this->company['agency']]);
    $manager = Companies::employee($this->company['tenant'], 'agency_manager', [$this->company['agency']]);
    $body = fn (?string $agency) => [
        'agency_id' => $agency, 'prices' => [['article_type_id' => $shirt, 'service_id' => $wash, 'price' => 900]],
    ];

    $this->actingAs($cashier)->getJson('/api/v1/price-list')->assertOk();
    $this->actingAs($cashier)->putJson('/api/v1/price-list', $body(null))->assertForbidden();
    $this->actingAs($manager)->putJson('/api/v1/price-list', $body($this->company['agency']->public_id))->assertOk();
    $this->actingAs($manager)->putJson('/api/v1/price-list', $body($other->public_id))->assertNotFound();
});

it('imports a starter catalog without prices, only into an empty catalog', function () {
    $this->actingAs($this->owner)->postJson('/api/v1/catalog/starter')->assertNoContent();

    $articles = $this->actingAs($this->owner)->getJson('/api/v1/article-types')->assertOk()->json('data');
    expect(count($articles))->toBe(count(array_merge(...array_values(ImportStarterCatalog::ARTICLES))) + count(ImportStarterCatalog::BY_WEIGHT))
        ->and(array_column($articles, 'name'))->toContain('Grand boubou')
        ->and(collect($articles)->firstWhere('name', 'Linge au kilo')['pricing_unit'])->toBe('kg');
    $this->actingAs($this->owner)->getJson('/api/v1/price-list')->assertJsonCount(0, 'data');

    $this->actingAs($this->owner)->postJson('/api/v1/catalog/starter')->assertUnprocessable();
});
