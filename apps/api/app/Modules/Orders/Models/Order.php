<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Customers\Models\Customer;
use App\Modules\Orders\Domain\OrderStatus;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commande déposée au comptoir. Les montants et les lignes sont figés à la réception ;
 * une commande ne se supprime pas, elle s'annule (motif et auteur conservés).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $number
 * @property int $agency_id
 * @property int $customer_id
 * @property OrderStatus $status
 * @property int $subtotal
 * @property int $discount_amount
 * @property ?string $discount_reason
 * @property int $total
 * @property CarbonImmutable $promised_at
 * @property ?string $notes
 * @property string $tracking_token
 * @property ?int $created_by
 * @property ?CarbonImmutable $cancelled_at
 * @property ?int $cancelled_by
 * @property ?string $cancel_reason
 * @property CarbonImmutable $created_at
 */
final class Order extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = ['id', 'public_id', 'tenant_id'];

    protected $attributes = ['status' => 'received', 'discount_amount' => 0];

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
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'total' => 'integer',
            'promised_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return HasMany<OrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('position');
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @param Builder<Order> $query */
    public function scopeVisibleTo(Builder $query, User $viewer): void
    {
        if (! $viewer->seesAllAgencies()) {
            $query->whereIn('orders.agency_id', $viewer->agencyIds());
        }
    }

    /**
     * Recherche au comptoir : numéro de commande ou d'étiquette, nom ou numéro du client.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);
        $query->where(function (Builder $q) use ($term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where('orders.number', 'ilike', $like)
                ->orWhereHas('customer', fn (Builder $c) => $c->search($term));
        });
    }
}
