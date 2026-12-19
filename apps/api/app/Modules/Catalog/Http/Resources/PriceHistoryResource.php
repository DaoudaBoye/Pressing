<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\PriceListItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PriceListItem */
final class PriceHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price' => $this->price,
            'agency' => $this->agency_id === null ? null : [
                'id' => $this->agency?->public_id,
                'name' => $this->agency?->name,
            ],
            'author' => $this->author?->name,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
