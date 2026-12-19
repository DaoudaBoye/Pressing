<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Resources;

use App\Modules\Staff\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Role */
final class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'label' => $this->label ?? $this->name,
            'description' => $this->description,
            'is_locked' => $this->is_locked,
            /** @var list<string> */
            'permissions' => $this->whenLoaded('permissions', fn () => $this->permissions->pluck('name')->values()->all()),
            'users_count' => $this->when(isset($this->users_count), fn () => (int) $this->users_count),
        ];
    }
}
