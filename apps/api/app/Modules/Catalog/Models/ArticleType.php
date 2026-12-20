<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Catalog\Domain\PricingUnit;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Type d'article déposé au pressing (chemise, boubou, drap…).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property ?string $category
 * @property int $sort_order
 * @property bool $is_active
 * @property PricingUnit $pricing_unit
 */
final class ArticleType extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = ['id', 'public_id', 'tenant_id'];

    protected $attributes = ['sort_order' => 0, 'is_active' => true, 'pricing_unit' => 'piece'];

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
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'pricing_unit' => PricingUnit::class];
    }
}
