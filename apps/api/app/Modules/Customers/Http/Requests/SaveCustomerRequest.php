<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Requests;

use App\Core\Support\PhoneNumber;
use App\Core\Tenancy\TenantContext;
use App\Modules\Customers\Domain\CustomerType;
use App\Modules\Customers\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class SaveCustomerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => PhoneNumber::normalize($this->string('phone')->toString()) ?? $this->input('phone')]);
        }
        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim($this->string('email')->toString()))]);
        }
    }

    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer === null ? Gate::allows('create', Customer::class) : Gate::allows('update', $customer);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Customer|null $customer */
        $customer = $this->route('customer');
        $required = $customer === null ? 'required' : 'sometimes';

        return [
            'full_name' => [$required, 'string', 'min:2', 'max:120'],
            /** Numéro de téléphone ; « 77 123 45 67 » est converti en +221771234567. */
            'phone' => [$required, 'string', 'regex:/^\+\d{8,15}$/', Rule::unique('customers', 'phone')
                ->where('tenant_id', app(TenantContext::class)->id())
                ->ignore($customer?->id)],
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'type' => ['sometimes', Rule::enum(CustomerType::class)],
            'sms_opt_in' => ['sometimes', 'boolean'],
            'whatsapp_opt_in' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['full_name' => 'nom', 'type' => 'type de client', 'notes' => 'remarques'];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Le numéro de téléphone est invalide.',
            'phone.unique' => 'Un client avec ce numéro existe déjà.',
        ];
    }
}
