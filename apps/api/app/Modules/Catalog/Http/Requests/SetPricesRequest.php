<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Core\Tenancy\Rules\TenantExists;
use App\Modules\Catalog\Models\PriceListItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class SetPricesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', PriceListItem::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** Agence dont on modifie les tarifs propres ; absent = tarifs de l'entreprise. */
            'agency_id' => ['nullable', 'string', new TenantExists('agencies')],
            'prices' => ['required', 'array', 'min:1', 'max:500'],
            'prices.*.article_type_id' => ['required', 'string', new TenantExists('article_types')],
            'prices.*.service_id' => ['required', 'string', new TenantExists('services')],
            /** Prix en XOF ; null = non proposé (entreprise) ou retour au tarif de l'entreprise (agence). */
            'prices.*.price' => ['present', 'nullable', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'agency_id' => 'agence',
            'prices' => 'prix',
            'prices.*.article_type_id' => 'article',
            'prices.*.service_id' => 'prestation',
            'prices.*.price' => 'prix',
        ];
    }
}
