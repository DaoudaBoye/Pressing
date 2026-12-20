<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use App\Core\Tenancy\Rules\TenantExists;

/** Règles communes au devis et à la création : seules des références et des quantités. */
final class OrderLinesRules
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            /** Agence de dépôt (UUID). */
            'agency_id' => ['required', 'string', new TenantExists('agencies')],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.article_type_id' => ['required', 'string', new TenantExists('article_types')],
            'lines.*.service_id' => ['required', 'string', new TenantExists('services')],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            /** Poids pesé en grammes, obligatoire pour un article au kilo (ex. 3 500 pour 3,5 kg). */
            'lines.*.weight_grams' => ['nullable', 'integer', 'min:50', 'max:500000'],
            'lines.*.option_ids' => ['sometimes', 'array', 'max:10'],
            'lines.*.option_ids.*' => ['string', new TenantExists('service_options')],
            'lines.*.notes' => ['nullable', 'string', 'max:500'],
            /** Remise en FCFA (permission « orders.discount »). */
            'discount_amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return [
            'agency_id' => 'agence',
            'lines' => 'articles',
            'lines.*.article_type_id' => 'article',
            'lines.*.service_id' => 'prestation',
            'lines.*.quantity' => 'quantité',
            'lines.*.weight_grams' => 'poids',
            'lines.*.option_ids.*' => 'option',
            'lines.*.notes' => 'remarques',
            'discount_amount' => 'remise',
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['lines.required' => 'Ajoutez au moins un article.', 'lines.min' => 'Ajoutez au moins un article.'];
    }
}
