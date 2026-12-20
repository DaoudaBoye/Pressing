<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class QuoteOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Order::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return OrderLinesRules::rules();
    }

    public function attributes(): array
    {
        return OrderLinesRules::attributes();
    }

    public function messages(): array
    {
        return OrderLinesRules::messages();
    }
}
