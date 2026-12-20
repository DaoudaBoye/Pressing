<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use App\Core\Support\PhoneNumber;
use App\Core\Tenancy\TenantContext;
use App\Modules\Organization\Models\Agency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class SaveAgencyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim($this->string('code')->toString()))]);
        }
        if ($this->filled('phone')) {
            $this->merge(['phone' => PhoneNumber::normalize($this->string('phone')->toString()) ?? $this->input('phone')]);
        }
    }

    public function authorize(): bool
    {
        $agency = $this->route('agency');

        return $agency === null ? Gate::allows('create', Agency::class) : Gate::allows('update', $agency);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Agency|null $agency */
        $agency = $this->route('agency');
        $required = $agency === null ? 'required' : 'sometimes';

        return [
            /** Préfixe des numéros de commande, 2 à 10 lettres ou chiffres (ex. PLT). */
            'code' => [$required, 'string', 'regex:/^[A-Z0-9]{2,10}$/', Rule::unique('agencies', 'code')
                ->where('tenant_id', app(TenantContext::class)->id())
                ->ignore($agency?->id)],
            'name' => [$required, 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^\+\d{8,15}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => 'code', 'name' => 'nom', 'phone' => 'téléphone', 'address' => 'adresse'];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Le code doit contenir 2 à 10 lettres ou chiffres.',
            'phone.regex' => 'Le numéro de téléphone est invalide.',
        ];
    }
}
