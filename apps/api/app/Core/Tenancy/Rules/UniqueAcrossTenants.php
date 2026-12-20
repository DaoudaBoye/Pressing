<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Rules;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Unicité sur toute la plateforme (ex. identifiants de connexion), vérifiée malgré la
 * Row Level Security. Ne révèle rien d'autre que « déjà utilisé ».
 */
final readonly class UniqueAcrossTenants implements ValidationRule
{
    public function __construct(
        private string $table,
        private string $column,
        private ?string $ignorePublicId = null,
        private bool $caseInsensitive = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $taken = app(TenantContext::class)->bypass(function () use ($value) {
            $query = DB::table($this->table);
            $this->caseInsensitive
                ? $query->whereRaw("lower({$this->column}) = ?", [mb_strtolower((string) $value)])
                : $query->where($this->column, $value);
            if ($this->ignorePublicId !== null) {
                $query->where('public_id', '!=', $this->ignorePublicId);
            }

            return $query->exists();
        });

        if ($taken) {
            $fail('Ce :attribute est déjà utilisé.');
        }
    }
}
