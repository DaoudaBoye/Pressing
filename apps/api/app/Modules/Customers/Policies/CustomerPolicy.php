<?php

declare(strict_types=1);

namespace App\Modules\Customers\Policies;

use App\Modules\Customers\Models\Customer;
use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\User;

final class CustomerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::CustomersView) || $actor->hasPermission(Permission::CustomersManage);
    }

    public function view(User $actor, Customer $customer): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::CustomersManage);
    }

    public function update(User $actor, Customer $customer): bool
    {
        return $actor->hasPermission(Permission::CustomersManage);
    }
}
