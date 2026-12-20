<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Actions\ImportStarterCatalog;
use App\Modules\Catalog\Actions\SetPrices;
use App\Modules\Catalog\Domain\PriceList;
use App\Modules\Catalog\Http\Requests\SetPricesRequest;
use App\Modules\Catalog\Http\Resources\PriceEntryResource;
use App\Modules\Catalog\Http\Resources\PriceHistoryResource;
use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\PriceListItem;
use App\Modules\Catalog\Models\Service;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class PriceListController
{
    /**
     * Grille tarifaire courante.
     *
     * Paramètre `agency` (UUID) : ajoute les tarifs propres à cette agence.
     */
    public function index(Request $request, PriceList $priceList): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PriceListItem::class);

        return PriceEntryResource::collection($this->entries($priceList, $this->agency($request, $request->string('agency')->toString())));
    }

    /** Modifier des prix : seuls les prix réellement changés créent une nouvelle ligne. */
    public function update(SetPricesRequest $request, SetPrices $setPrices, PriceList $priceList): AnonymousResourceCollection
    {
        /** @var User $actor */
        $actor = $request->user();
        $agency = $this->agency($request, $request->string('agency_id')->toString());

        $articles = ArticleType::query()->whereIn('public_id', collect($request->input('prices'))->pluck('article_type_id'))->get()->keyBy('public_id');
        $services = Service::query()->whereIn('public_id', collect($request->input('prices'))->pluck('service_id'))->get()->keyBy('public_id');

        $setPrices($actor, array_map(fn (array $row) => [
            'article' => $articles[$row['article_type_id']],
            'service' => $services[$row['service_id']],
            'price' => $row['price'] === null ? null : (int) $row['price'],
        ], $request->validated('prices')), $agency);

        return PriceEntryResource::collection($this->entries($priceList, $agency));
    }

    /**
     * Historique des prix d'un article pour une prestation (entreprise et agences visibles).
     *
     * Paramètre obligatoire : `service` (UUID).
     */
    public function history(Request $request, ArticleType $articleType): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PriceListItem::class);
        $article = $articleType;
        $service = Service::query()->where('public_id', $request->string('service')->toString())->firstOrFail();
        /** @var User $actor */
        $actor = $request->user();

        return PriceHistoryResource::collection(
            PriceListItem::query()
                ->with(['agency', 'author'])
                ->where('article_type_id', $article->id)
                ->where('service_id', $service->id)
                ->when(! $actor->seesAllAgencies(), fn ($q) => $q->where(
                    fn ($w) => $w->whereNull('agency_id')->orWhereIn('agency_id', $actor->agencyIds())
                ))
                ->orderByDesc('id')
                ->limit(100)
                ->get()
        );
    }

    /** Importer le catalogue de départ (articles et prestations, sans prix). */
    public function starter(ImportStarterCatalog $import): Response
    {
        Gate::authorize('create', ArticleType::class);
        $import();

        return response()->noContent();
    }

    /** @return list<array<string, mixed>> */
    private function entries(PriceList $priceList, ?Agency $agency): array
    {
        $entries = $priceList->current($agency);
        $articles = ArticleType::query()->whereIn('id', array_column($entries, 'article_type_id'))->pluck('public_id', 'id');
        $services = Service::query()->whereIn('id', array_column($entries, 'service_id'))->pluck('public_id', 'id');

        return array_values(array_map(fn (array $entry) => [
            ...$entry,
            'article_type_id' => $articles[$entry['article_type_id']],
            'service_id' => $services[$entry['service_id']],
        ], $entries));
    }

    /** Agence demandée, limitée à celles que l'employé peut voir (404 sinon). */
    private function agency(Request $request, string $publicId): ?Agency
    {
        if ($publicId === '') {
            return null;
        }
        /** @var User $actor */
        $actor = $request->user();

        return Agency::query()->visibleTo($actor)->where('public_id', $publicId)->firstOrFail();
    }
}
