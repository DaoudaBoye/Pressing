<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Suivi public (QR code du ticket) : aucune donnée personnelle du client,
 * seulement l'état de la commande et où la retirer.
 *
 * @mixin Order
 */
final class TrackingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'status' => $this->status,
            'status_label' => $this->status->label(),
            'company' => $this->tenant_name,
            'agency' => ['name' => $this->agency->name, 'phone' => $this->agency->phone, 'address' => $this->agency->address],
            'pieces' => $this->items->count(),
            'pieces_ready' => $this->items->filter(fn ($item) => in_array($item->status->value, ['ready', 'delivered'], true))->count(),
            'total' => $this->total,
            'promised_at' => $this->promised_at->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
