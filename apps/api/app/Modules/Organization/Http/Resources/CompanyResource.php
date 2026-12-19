<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Resources;

use App\Core\Tenancy\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tenant */
final class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'tax_id' => $this->tax_id,
            'currency' => $this->currency,
            'timezone' => $this->timezone,
        ];
    }
}
