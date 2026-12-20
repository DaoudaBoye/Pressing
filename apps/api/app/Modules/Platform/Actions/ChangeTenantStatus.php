<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantStatus;
use Illuminate\Validation\ValidationException;

final readonly class ChangeTenantStatus
{
    public function __construct(private AuditLogger $audit) {}

    public function suspend(Tenant $tenant, string $reason): Tenant
    {
        if ($tenant->status === TenantStatus::Suspended) {
            throw ValidationException::withMessages(['tenant' => 'Cette entreprise est déjà suspendue.']);
        }

        $previous = $tenant->status;
        $tenant->forceFill([
            'status' => TenantStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ])->save();

        $this->audit->record('tenant.suspended', $tenant, ['from' => $previous->value, 'reason' => $reason], $tenant->id);

        return $tenant;
    }

    public function reactivate(Tenant $tenant): Tenant
    {
        if ($tenant->status !== TenantStatus::Suspended) {
            throw ValidationException::withMessages(['tenant' => 'Cette entreprise n\'est pas suspendue.']);
        }

        $status = $tenant->trial_ends_at?->isFuture() ? TenantStatus::Trialing : TenantStatus::Active;
        $tenant->forceFill(['status' => $status, 'suspended_at' => null, 'suspension_reason' => null])->save();

        $this->audit->record('tenant.reactivated', $tenant, ['to' => $status->value], $tenant->id);

        return $tenant;
    }
}
