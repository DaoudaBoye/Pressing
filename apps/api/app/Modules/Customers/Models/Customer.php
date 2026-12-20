<?php

declare(strict_types=1);

namespace App\Modules\Customers\Models;

use App\Core\Tenancy\BelongsToTenant;
use App\Modules\Customers\Domain\CustomerType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Client d'une entreprise. Jamais supprimé : il porte l'historique des commandes,
 * on l'archive.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $full_name
 * @property string $phone
 * @property ?string $email
 * @property ?string $address
 * @property CustomerType $type
 * @property bool $sms_opt_in
 * @property bool $whatsapp_opt_in
 * @property ?string $notes
 * @property ?CarbonImmutable $archived_at
 * @property ?CarbonImmutable $created_at
 */
final class Customer extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = ['id', 'public_id', 'tenant_id', 'archived_at'];

    /** Valeurs par défaut identiques à celles de la base, pour la réponse à la création. */
    protected $attributes = ['type' => 'individual', 'sms_opt_in' => true, 'whatsapp_opt_in' => false];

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
            'type' => CustomerType::class,
            'sms_opt_in' => 'boolean',
            'whatsapp_opt_in' => 'boolean',
            'archived_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * Recherche au comptoir : chiffres → numéro (fragment), sinon nom (insensible à la casse).
     *
     * @param  Builder<Customer>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);
        $digits = preg_replace('/\D/', '', $term) ?? '';

        $query->where(function (Builder $q) use ($term, $digits) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where('full_name', 'ilike', $like);
            if (strlen($digits) >= 3) {
                $q->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }
}
