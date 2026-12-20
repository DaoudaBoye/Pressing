<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Requests;

use App\Core\Support\PhoneNumber;
use App\Core\Tenancy\Rules\TenantExists;
use App\Core\Tenancy\Rules\UniqueAcrossTenants;
use App\Modules\Staff\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

final class SaveUserRequest extends FormRequest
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
        $user = $this->route('user');

        return $user === null ? Gate::allows('create', User::class) : Gate::allows('update', $user);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');
        $creating = $user === null;
        $required = $creating ? 'required' : 'sometimes';
        $identifier = $creating ? ['nullable'] : ['sometimes', 'nullable'];

        return [
            'name' => [$required, 'string', 'max:120'],
            'email' => [...$identifier, 'email:rfc', 'max:120', 'required_without:phone', new UniqueAcrossTenants('users', 'email', $user?->public_id, caseInsensitive: true)],
            'phone' => [...$identifier, 'string', 'regex:/^\+\d{8,15}$/', 'required_without:email', new UniqueAcrossTenants('users', 'phone', $user?->public_id)],
            'password' => [$creating ? 'required' : 'nullable', 'string', Password::min(8)->letters()->numbers()],
            'role_ids' => [$required, 'array', 'min:1'],
            'role_ids.*' => ['string', new TenantExists('roles')],
            'agency_ids' => [$required, 'array', 'min:1'],
            'agency_ids.*' => ['string', new TenantExists('agencies')],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom', 'email' => 'e-mail', 'phone' => 'téléphone', 'password' => 'mot de passe',
            'role_ids' => 'rôles', 'role_ids.*' => 'rôle', 'agency_ids' => 'agences', 'agency_ids.*' => 'agence',
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Le numéro de téléphone est invalide.'];
    }
}
