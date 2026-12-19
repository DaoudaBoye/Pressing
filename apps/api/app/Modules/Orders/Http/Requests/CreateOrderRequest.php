<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use App\Core\Tenancy\Rules\TenantExists;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

final class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Order::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...OrderLinesRules::rules(),
            /** Client (UUID), non archivé. */
            'customer_id' => ['required', 'string', new TenantExists('customers')],
            'discount_reason' => ['nullable', 'required_unless:discount_amount,0,null', 'string', 'max:255'],
            /** Date de retrait annoncée ; par défaut, selon le délai des prestations. */
            'promised_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ((int) $this->input('discount_amount', 0) > 0 && ! Gate::allows('discount', Order::class)) {
                    $validator->errors()->add('discount_amount', 'Vous n\'avez pas le droit d\'accorder une remise.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            ...OrderLinesRules::attributes(),
            'customer_id' => 'client',
            'discount_reason' => 'motif de la remise',
            'promised_at' => 'date de retrait',
            'notes' => 'remarques',
        ];
    }

    public function messages(): array
    {
        return [
            ...OrderLinesRules::messages(),
            'discount_reason.required_unless' => 'Indiquez le motif de la remise.',
            'promised_at.after' => 'La date de retrait doit être dans le futur.',
        ];
    }
}
