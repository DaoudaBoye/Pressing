<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Resources;

use App\Core\Tenancy\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tenant */
final class TenantResource extends JsonResource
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
            'suspended_at' => $this->suspended_at?->toIso8601String(),
            'suspension_reason' => $this->suspension_reason,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'agencies_count' => (int) ($this->agencies_count ?? 0),
            'users_count' => (int) ($this->users_count ?? 0),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
