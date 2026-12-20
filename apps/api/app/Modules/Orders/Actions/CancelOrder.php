<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Orders\Domain\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Staff\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Annulation d'une commande non encore traitée. Rien n'est supprimé. */
final readonly class CancelOrder
{
    public function __construct(private AuditLogger $audit) {}

    public function __invoke(User $actor, Order $order, string $reason): Order
    {
        if (! $order->status->isCancellable()) {
            throw ValidationException::withMessages([
                'reason' => "Une commande « {$order->status->label()} » ne peut plus être annulée.",
            ]);
        }

        DB::transaction(function () use ($actor, $order, $reason) {
            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => CarbonImmutable::now(),
                'cancelled_by' => $actor->id,
                'cancel_reason' => $reason,
            ])->save();
            $order->items()->update(['status' => OrderStatus::Cancelled->value]);
        });

        $this->audit->record('order.cancelled', $order, [
            'number' => $order->number,
            'total' => $order->total,
            'reason' => $reason,
        ]);

        return $order;
    }
}
