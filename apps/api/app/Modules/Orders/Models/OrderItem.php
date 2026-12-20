<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Orders\Domain\OrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pièce physique d'une commande, identifiée par son étiquette.
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $order_line_id
 * @property string $code
 * @property OrderStatus $status
 */
final class OrderItem extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = ['id', 'public_id', 'tenant_id'];

    protected $attributes = ['status' => 'received'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }

    /** @return BelongsTo<OrderLine, $this> */
    public function line(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class, 'order_line_id');
    }
}
