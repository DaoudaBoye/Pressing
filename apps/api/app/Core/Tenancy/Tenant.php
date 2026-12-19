<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Une entreprise cliente de la plateforme (un pressing et ses agences).
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $slug
 * @property TenantStatus $status
 * @property ?CarbonImmutable $trial_ends_at
 * @property ?CarbonImmutable $suspended_at
 * @property ?string $suspension_reason
 * @property string $country_code
 * @property string $currency
 * @property string $timezone
 * @property ?string $phone
 * @property ?string $email
 * @property ?string $address
 * @property ?string $tax_id
 * @property CarbonImmutable $created_at
 */
class Tenant extends Model
{
    use HasUuids;

    protected $guarded = ['id', 'public_id'];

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
        return [
            'status' => TenantStatus::class,
            'trial_ends_at' => 'immutable_datetime',
            'suspended_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
