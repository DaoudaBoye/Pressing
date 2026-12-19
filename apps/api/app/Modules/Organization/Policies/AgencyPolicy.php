<?php

declare(strict_types=1);

namespace App\Modules\Organization\Policies;

use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\User;

final class AgencyPolicy
{
    /** Tout employé voit les agences auxquelles il a accès. */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Agency $agency): bool
    {
        return $actor->canAccessAgency($agency);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::AgenciesManage);
    }

    public function update(User $actor, Agency $agency): bool
    {
        return $actor->hasPermission(Permission::AgenciesManage) && $actor->canAccessAgency($agency);
    }
}
