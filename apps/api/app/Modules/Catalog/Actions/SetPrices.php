<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Catalog\Domain\PriceList;
use App\Modules\Catalog\Models\ArticleType;
use App\Modules\Catalog\Models\PriceListItem;
use App\Modules\Catalog\Models\Service;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre des prix : une nouvelle ligne par prix réellement modifié, jamais de mise à jour.
 */
final readonly class SetPrices
{
    public function __construct(private PriceList $priceList, private AuditLogger $audit) {}

    /**
     * @param  list<array{article: ArticleType, service: Service, price: ?int}>  $prices
     * @return int Nombre de prix modifiés
     */
    public function __invoke(User $actor, array $prices, ?Agency $agency = null): int
    {
        return DB::transaction(function () use ($actor, $prices, $agency) {
            $current = $this->priceList->current($agency);
            $changes = [];

            foreach ($prices as ['article' => $article, 'service' => $service, 'price' => $price]) {
                $entry = $current[$article->id.':'.$service->id] ?? null;
                $before = $agency ? $entry['agency_price'] ?? null : $entry['default_price'] ?? null;
                if ($before === $price) {
                    continue;
                }

                PriceListItem::query()->create([
                    'article_type_id' => $article->id,
                    'service_id' => $service->id,
                    'agency_id' => $agency?->id,
                    'price' => $price,
                    'created_by' => $actor->id,
                ]);
                $changes["{$article->name} · {$service->name}"] = ['from' => $before, 'to' => $price];
            }

            if ($changes !== []) {
                $this->audit->record($agency ? 'price.agency_changed' : 'price.changed', $agency, $changes);
            }

            return count($changes);
        });
    }
}
