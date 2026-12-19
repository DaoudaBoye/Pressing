<?php

declare(strict_types=1);

namespace App\Modules\Staff\Policies;

use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\User;

final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::UsersView) || $actor->hasPermission(Permission::UsersManage);
    }

    public function view(User $actor, User $user): bool
    {
        return $this->viewAny($actor) && $this->isVisible($actor, $user);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::UsersManage);
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->hasPermission(Permission::UsersManage) && $this->isVisible($actor, $user);
    }

    private function isVisible(User $actor, User $user): bool
    {
        return User::query()->visibleTo($actor)->whereKey($user->id)->exists();
    }
}
