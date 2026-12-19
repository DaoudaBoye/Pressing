<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Catalog\Domain\OptionPricing;
use Illuminate\Database\Eloquent\Model;

/**
 * Option appliquée à une ligne (express, détachage…), copiée au moment de la réception.
 *
 * @property int $id
 * @property int $order_line_id
 * @property int $service_option_id
 * @property string $name
 * @property OptionPricing $pricing
 * @property int $rate
 * @property int $unit_surcharge
 */
final class OrderLineOption extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return [
            'pricing' => OptionPricing::class,
            'rate' => 'integer',
            'unit_surcharge' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
