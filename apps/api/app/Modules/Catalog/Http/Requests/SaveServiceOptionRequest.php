<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Core\Tenancy\Rules\UniqueNameInTenant;
use App\Modules\Catalog\Domain\OptionPricing;
use App\Modules\Catalog\Models\ServiceOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class SaveServiceOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows($this->route('service_option') ? 'update' : 'create', ServiceOption::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var ServiceOption|null $option */
        $option = $this->route('service_option');
        $required = $option === null ? 'required' : 'sometimes';
        $percent = $this->input('pricing', $option?->pricing->value) === OptionPricing::Percent->value;

        return [
            'name' => [$required, 'string', 'min:2', 'max:80', new UniqueNameInTenant('service_options', $option?->id)],
            'pricing' => [$required, Rule::enum(OptionPricing::class)],
            /** XOF pour un montant fixe, points de pourcentage sinon (50 = +50 %). */
            'amount' => [$required, 'integer', 'min:0', $percent ? 'max:500' : 'max:10000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['pricing' => 'mode de calcul', 'amount' => 'montant'];
    }
}
