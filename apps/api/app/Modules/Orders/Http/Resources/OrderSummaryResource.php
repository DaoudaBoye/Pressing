<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
final class OrderSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'number' => $this->number,
            'status' => $this->status,
            'status_label' => $this->status->label(),
            'customer' => [
                'id' => $this->customer->public_id,
                'full_name' => $this->customer->full_name,
                'phone' => $this->customer->phone,
            ],
            'agency' => ['id' => $this->agency->public_id, 'code' => $this->agency->code, 'name' => $this->agency->name],
            /** Nombre de pièces (étiquettes). */
            'pieces' => (int) $this->items_count,
            'total' => $this->total,
            'promised_at' => $this->promised_at->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
