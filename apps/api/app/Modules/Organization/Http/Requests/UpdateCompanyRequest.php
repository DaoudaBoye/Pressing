<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use App\Core\Support\PhoneNumber;
use App\Modules\Staff\Domain\Permission;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCompanyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => PhoneNumber::normalize($this->string('phone')->toString()) ?? $this->input('phone')]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::CompanyManage) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^\+\d{8,15}$/'],
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            /** NINEA */
            'tax_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'phone' => 'téléphone', 'address' => 'adresse', 'tax_id' => 'NINEA'];
    }
}
