<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne de la grille tarifaire, jamais modifiée : un nouveau prix est une nouvelle ligne.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $article_type_id
 * @property int $service_id
 * @property ?int $agency_id
 * @property ?int $price
 * @property ?int $created_by
 * @property CarbonImmutable $created_at
 */
final class PriceListItem extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
