<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Catalog\Domain\OptionPricing;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Option ajoutée à un article (express, détachage…).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property OptionPricing $pricing
 * @property int $amount
 * @property bool $is_active
 */
final class ServiceOption extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = ['id', 'public_id', 'tenant_id'];

    protected $attributes = ['is_active' => true];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'amount' => 'integer', 'pricing' => OptionPricing::class];
    }
}
