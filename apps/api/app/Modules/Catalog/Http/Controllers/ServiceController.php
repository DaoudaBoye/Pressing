<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Actions\SaveCatalogEntry;
use App\Modules\Catalog\Http\Requests\SaveServiceRequest;
use App\Modules\Catalog\Http\Resources\ServiceResource;
use App\Modules\Catalog\Models\Service;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class ServiceController
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Service::class);

        return ServiceResource::collection(Service::query()->orderBy('sort_order')->orderBy('name')->get());
    }

    public function store(SaveServiceRequest $request, SaveCatalogEntry $save): ServiceResource
    {
        return new ServiceResource($save(new Service, $request->validated(), 'service'));
    }

    public function update(SaveServiceRequest $request, Service $service, SaveCatalogEntry $save): ServiceResource
    {
        return new ServiceResource($save($service, $request->validated(), 'service'));
    }
}
