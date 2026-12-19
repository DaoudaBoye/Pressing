<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ServiceOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceOption */
final class ServiceOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'pricing' => $this->pricing,
            'pricing_label' => $this->pricing->label(),
            'amount' => $this->amount,
            'is_active' => $this->is_active,
        ];
    }
}
