<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Tenancy\TenantContext;
use App\Modules\Organization\Actions\UpdateCompany;
use App\Modules\Organization\Http\Requests\UpdateCompanyRequest;
use App\Modules\Organization\Http\Resources\CompanyResource;

final class CompanyController
{
    /** Informations de l'entreprise. */
    public function show(TenantContext $context): CompanyResource
    {
        return new CompanyResource($context->require());
    }

    /** Modifier les informations de l'entreprise. */
    public function update(UpdateCompanyRequest $request, UpdateCompany $update): CompanyResource
    {
        return new CompanyResource($update($request->validated()));
    }
}
