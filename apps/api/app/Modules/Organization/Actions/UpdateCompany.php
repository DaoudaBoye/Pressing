<?php

declare(strict_types=1);

namespace App\Modules\Organization\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantContext;

final readonly class UpdateCompany
{
    public function __construct(
        private TenantContext $context,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{name?: string, phone?: ?string, email?: ?string, address?: ?string, tax_id?: ?string}  $data
     */
    public function __invoke(array $data): Tenant
    {
        $tenant = $this->context->require();
        $tenant->fill($data)->save();
        $this->audit->record('company.updated', $tenant, AuditLogger::diff($tenant));

        return $tenant;
    }
}
