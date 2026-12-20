<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Customers\Http\Resources\CustomerResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderLine;
use App\Modules\Orders\Models\OrderLineOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
final class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'number' => $this->number,
            'status' => $this->status,
            'status_label' => $this->status->label(),
            'customer' => new CustomerResource($this->customer),
            'agency' => [
                'id' => $this->agency->public_id,
                'code' => $this->agency->code,
                'name' => $this->agency->name,
                'phone' => $this->agency->phone,
                'address' => $this->agency->address,
            ],
            'lines' => $this->lines->map(fn (OrderLine $line) => [
                'article_name' => $line->article_name,
                'service_name' => $line->service_name,
                'quantity' => $line->quantity,
                'pricing_unit' => $line->pricing_unit,
                /** Poids pesé, pour le linge au kilo. */
                'weight_grams' => $line->weight_grams,
                'unit_price' => $line->unit_price,
                'options_amount' => $line->options_amount,
                'line_total' => $line->line_total,
                'notes' => $line->notes,
                'options' => $line->options->map(fn (OrderLineOption $option) => [
                    'name' => $option->name,
                    'unit_surcharge' => $option->unit_surcharge,
                ])->values(),
                /** Étiquettes des pièces de la ligne. */
                'items' => $this->items->where('order_line_id', $line->id)->map(fn (OrderItem $item) => [
                    'id' => $item->public_id,
                    'code' => $item->code,
                    'status' => $item->status,
                    'status_label' => $item->status->label(),
                ])->values(),
            ])->values(),
            'pieces' => $this->items->count(),
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'discount_reason' => $this->discount_reason,
            'total' => $this->total,
            'promised_at' => $this->promised_at->toIso8601String(),
            'notes' => $this->notes,
            /** Chemin de la page publique de suivi, encodé dans le QR code du ticket client. */
            'tracking_path' => '/suivi/'.$this->tracking_token,
            'created_by' => $this->author?->name,
            'created_at' => $this->created_at->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by' => $this->canceller?->name,
            'cancel_reason' => $this->cancel_reason,
            'can' => [
                'cancel' => $this->status->isCancellable() && ($request->user()?->can('cancel', $this->resource) ?? false),
            ],
        ];
    }
}
