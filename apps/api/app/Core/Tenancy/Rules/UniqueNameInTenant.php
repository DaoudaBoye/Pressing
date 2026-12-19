<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Rules;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Nom unique dans l'entreprise courante, sans tenir compte de la casse. */
final readonly class UniqueNameInTenant implements ValidationRule
{
    public function __construct(private string $table, private ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $taken = DB::table($this->table)
            ->where('tenant_id', app(TenantContext::class)->id())
            ->whereRaw('lower(name) = lower(?)', [trim($value)])
            ->when($this->ignoreId, fn ($q, int $id) => $q->where('id', '!=', $id))
            ->exists();

        if ($taken) {
            $fail('Ce nom est déjà utilisé.');
        }
    }
}
