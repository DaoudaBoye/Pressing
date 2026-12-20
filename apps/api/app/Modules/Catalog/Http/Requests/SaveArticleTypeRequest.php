<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Core\Tenancy\Rules\UniqueNameInTenant;
use App\Modules\Catalog\Domain\PricingUnit;
use App\Modules\Catalog\Models\ArticleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class SaveArticleTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows($this->route('article_type') ? 'update' : 'create', ArticleType::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var ArticleType|null $article */
        $article = $this->route('article_type');
        $required = $article === null ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:2', 'max:80', new UniqueNameInTenant('article_types', $article?->id)],
            /** Regroupement à l'écran de réception (Hauts, Linge de maison…). */
            'category' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
            /** Facturation à la pièce (par défaut) ou au kilo. */
            'pricing_unit' => ['sometimes', Rule::enum(PricingUnit::class)],
        ];
    }

    public function attributes(): array
    {
        return ['category' => 'catégorie', 'sort_order' => 'ordre', 'pricing_unit' => 'facturation'];
    }
}
