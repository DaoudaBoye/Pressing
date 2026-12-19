<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateTenantRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            /** Prolonger ou raccourcir l'essai gratuit. */
            'trial_ends_at' => ['nullable', 'date'],
        ];
    }
}
