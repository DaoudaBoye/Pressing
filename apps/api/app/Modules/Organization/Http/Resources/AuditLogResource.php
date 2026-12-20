<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Resources;

use App\Core\Audit\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
final class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'actor' => [
                'type' => $this->actor_type,
                'name' => $this->actor_name,
            ],
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            /** @var array<string, mixed>|null */
            'changes' => $this->changes,
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
