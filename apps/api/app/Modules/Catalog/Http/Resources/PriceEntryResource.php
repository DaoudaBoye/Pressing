<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prix courant d'un couple article × prestation.
 *
 * @property-read array{article_type_id: string, service_id: string, default_price: ?int, agency_price: ?int, has_agency_price: bool} $resource
 */
final class PriceEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $entry = $this->resource;
        /** @var int|null $price */
        $price = $entry['has_agency_price'] ? $entry['agency_price'] : $entry['default_price'];

        return [
            'article_type_id' => (string) $entry['article_type_id'],
            'service_id' => (string) $entry['service_id'],
            /** Tarif de l'entreprise (XOF), null si non proposé. */
            'default_price' => $entry['default_price'] === null ? null : (int) $entry['default_price'],
            /** Tarif propre à l'agence demandée, null s'il n'y en a pas. */
            'agency_price' => $entry['has_agency_price'] ? (int) $entry['agency_price'] : null,
            /** Prix appliqué à la réception (XOF), null si non proposé. */
            'price' => $price === null ? null : (int) $price,
        ];
    }
}
