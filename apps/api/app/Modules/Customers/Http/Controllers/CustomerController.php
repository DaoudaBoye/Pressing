<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Controllers;

use App\Modules\Customers\Actions\SaveCustomer;
use App\Modules\Customers\Actions\SetCustomerArchived;
use App\Modules\Customers\Http\Requests\SaveCustomerRequest;
use App\Modules\Customers\Http\Resources\CustomerResource;
use App\Modules\Customers\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class CustomerController
{
    /**
     * Clients de l'entreprise, recherche par nom ou fragment de numéro.
     *
     * Paramètres : `search`, `archived` (1 pour les clients archivés), `per_page`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->when($request->string('search')->trim()->toString(), fn (Builder $q, string $search) => $q->search($search))
            ->when(
                $request->boolean('archived'),
                fn (Builder $q) => $q->whereNotNull('archived_at'),
                fn (Builder $q) => $q->whereNull('archived_at'),
            )
            ->orderBy('full_name')
            ->orderBy('id')
            ->cursorPaginate(min($request->integer('per_page', 25), 100));

        return CustomerResource::collection($customers);
    }

    public function store(SaveCustomerRequest $request, SaveCustomer $save): CustomerResource
    {
        return new CustomerResource($save($request->validated()));
    }

    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function update(SaveCustomerRequest $request, Customer $customer, SaveCustomer $save): CustomerResource
    {
        return new CustomerResource($save($request->validated(), $customer));
    }

    /** Archiver : le client disparaît des recherches, son historique reste. */
    public function archive(Customer $customer, SetCustomerArchived $archive): CustomerResource
    {
        Gate::authorize('update', $customer);

        return new CustomerResource($archive($customer, true));
    }

    public function restore(Customer $customer, SetCustomerArchived $archive): CustomerResource
    {
        Gate::authorize('update', $customer);

        return new CustomerResource($archive($customer, false));
    }
}
