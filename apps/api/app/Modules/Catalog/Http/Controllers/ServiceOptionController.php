<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Actions\SaveCatalogEntry;
use App\Modules\Catalog\Http\Requests\SaveServiceOptionRequest;
use App\Modules\Catalog\Http\Resources\ServiceOptionResource;
use App\Modules\Catalog\Models\ServiceOption;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class ServiceOptionController
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ServiceOption::class);

        return ServiceOptionResource::collection(ServiceOption::query()->orderBy('name')->get());
    }

    public function store(SaveServiceOptionRequest $request, SaveCatalogEntry $save): ServiceOptionResource
    {
        return new ServiceOptionResource($save(new ServiceOption, $request->validated(), 'service_option'));
    }

    public function update(SaveServiceOptionRequest $request, ServiceOption $serviceOption, SaveCatalogEntry $save): ServiceOptionResource
    {
        return new ServiceOptionResource($save($serviceOption, $request->validated(), 'service_option'));
    }
}
