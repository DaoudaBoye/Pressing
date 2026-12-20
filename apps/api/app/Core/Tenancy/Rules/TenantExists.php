<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Rules;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Remplace la règle « exists » pour toute référence entrante : l'enregistrement doit
 * exister ET appartenir à l'entreprise courante. Les identifiants exposés sont les public_id.
 */
final readonly class TenantExists implements ValidationRule
{
    public function __construct(
        private string $table,
        private string $column = 'public_id',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $tenantId = app(TenantContext::class)->id();

        $exists = $tenantId !== null
            && is_scalar($value)
            && ($this->column !== 'public_id' || Str::isUuid((string) $value))
            && DB::table($this->table)
                ->where('tenant_id', $tenantId)
                ->where($this->column, (string) $value)
                ->exists();

        if (! $exists) {
            $fail('La valeur sélectionnée pour :attribute est invalide.');
        }
    }
}
