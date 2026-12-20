<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use App\Core\Support\PhoneNumber;
use App\Core\Tenancy\Rules\UniqueAcrossTenants;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class CreateTenantRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['phone', 'owner.phone', 'agency.phone'] as $key) {
            if (filled($this->input($key))) {
                data_set($merge, $key, PhoneNumber::normalize((string) $this->input($key)) ?? $this->input($key));
            }
        }
        if (filled($this->input('owner.email'))) {
            data_set($merge, 'owner.email', mb_strtolower(trim((string) $this->input('owner.email'))));
        }
        $this->merge(array_replace_recursive($this->all(), $merge));
    }

    public function authorize(): bool
    {
        return $this->user('platform')?->role->canManageTenants() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $phone = ['nullable', 'string', 'regex:/^\+\d{8,15}$/'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => $phone,
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'trial_days' => ['sometimes', 'integer', 'min:0', 'max:90'],

            'agency' => ['required', 'array'],
            'agency.code' => ['required', 'string', 'regex:/^[A-Z0-9]{2,10}$/i'],
            'agency.name' => ['required', 'string', 'max:120'],
            'agency.phone' => $phone,
            'agency.address' => ['nullable', 'string', 'max:255'],

            'owner' => ['required', 'array'],
            'owner.name' => ['required', 'string', 'max:120'],
            'owner.email' => ['nullable', 'email:rfc', 'max:120', 'required_without:owner.phone', new UniqueAcrossTenants('users', 'email', caseInsensitive: true)],
            'owner.phone' => [...$phone, 'required_without:owner.email', new UniqueAcrossTenants('users', 'phone')],
            'owner.password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom de l\'entreprise', 'agency.code' => 'code agence', 'agency.name' => 'nom de l\'agence',
            'owner.name' => 'nom du propriétaire', 'owner.email' => 'e-mail du propriétaire',
            'owner.phone' => 'téléphone du propriétaire', 'owner.password' => 'mot de passe du propriétaire',
        ];
    }
}
