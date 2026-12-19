<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Core\Tenancy\Rules\UniqueNameInTenant;
use App\Modules\Catalog\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class SaveServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows($this->route('service') ? 'update' : 'create', Service::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Service|null $service */
        $service = $this->route('service');
        $required = $service === null ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:2', 'max:80', new UniqueNameInTenant('services', $service?->id)],
            /** Délai de retrait proposé à la réception, en heures. */
            'default_turnaround_hours' => [$required, 'integer', 'min:1', 'max:720'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['default_turnaround_hours' => 'délai', 'sort_order' => 'ordre'];
    }
}
