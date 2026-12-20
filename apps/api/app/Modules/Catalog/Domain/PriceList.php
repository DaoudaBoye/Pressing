<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain;

use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\PriceListItem;
use App\Modules\Catalog\Models\Service;
use App\Modules\Organization\Models\Agency;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lecture de la grille tarifaire courante.
 *
 * Règles : la dernière ligne d'un couple article × service fait foi. Un tarif d'agence
 * l'emporte sur le tarif de l'entreprise ; une ligne d'agence à NULL rétablit le tarif
 * de l'entreprise ; un tarif d'entreprise à NULL signifie « prestation non proposée ».
 */
final class PriceList
{
    /**
     * Prix courants (entreprise, et agence si fournie), indexés par « article:service ».
     *
     * @return array<string, array{article_type_id: int, service_id: int, default_price: ?int, agency_price: ?int, has_agency_price: bool}>
     */
    public function current(?Agency $agency = null): array
    {
        $rows = PriceListItem::query()
            ->selectRaw('distinct on (article_type_id, service_id, coalesce(agency_id, 0)) article_type_id, service_id, agency_id, price')
            ->where(fn (Builder $q) => $agency
                ? $q->whereNull('agency_id')->orWhere('agency_id', $agency->id)
                : $q->whereNull('agency_id'))
            ->orderByRaw('article_type_id, service_id, coalesce(agency_id, 0), id desc')
            ->toBase()
            ->get();

        $entries = [];
        foreach ($rows as $row) {
            $key = $row->article_type_id.':'.$row->service_id;
            $entries[$key] ??= [
                'article_type_id' => (int) $row->article_type_id,
                'service_id' => (int) $row->service_id,
                'default_price' => null,
                'agency_price' => null,
                'has_agency_price' => false,
            ];
            $price = $row->price === null ? null : (int) $row->price;
            if ($row->agency_id === null) {
                $entries[$key]['default_price'] = $price;
            } else {
                $entries[$key]['agency_price'] = $price;
                $entries[$key]['has_agency_price'] = $price !== null;
            }
        }

        return $entries;
    }

    /** Prix applicable dans une agence, ou null si la prestation n'est pas proposée. */
    public function priceFor(ArticleType $article, Service $service, ?Agency $agency = null): ?int
    {
        $entry = $this->current($agency)[$article->id.':'.$service->id] ?? null;
        if ($entry === null) {
            return null;
        }

        return $entry['has_agency_price'] ? $entry['agency_price'] : $entry['default_price'];
    }
}
