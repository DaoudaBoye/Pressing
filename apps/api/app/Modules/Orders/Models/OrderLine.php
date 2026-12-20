<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Catalog\Domain\PricingUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ligne de commande figée (table en ajout seul).
 *
 * @property int $id
 * @property int $order_id
 * @property int $position
 * @property int $article_type_id
 * @property int $service_id
 * @property string $article_name
 * @property string $service_name
 * @property int $quantity
 * @property PricingUnit $pricing_unit
 * @property ?int $weight_grams
 * @property int $unit_price
 * @property int $options_amount
 * @property int $line_total
 * @property ?string $notes
 */
final class OrderLine extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'pricing_unit' => PricingUnit::class,
            'weight_grams' => 'integer',
            'unit_price' => 'integer',
            'options_amount' => 'integer',
            'line_total' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<OrderLineOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(OrderLineOption::class)->orderBy('id');
    }
}
