<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('cancel', $this->route('order'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:255']];
    }

    public function attributes(): array
    {
        return ['reason' => 'motif'];
    }
}
