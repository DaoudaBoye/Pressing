<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Core\Audit\AuditLogger;
use App\Modules\Staff\Domain\DefaultRole;
use App\Modules\Staff\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class SetUserActive
{
    public function __construct(private AuditLogger $audit) {}

    public function __invoke(User $actor, User $user, bool $active): User
    {
        if (! $active) {
            if ($actor->is($user)) {
                throw ValidationException::withMessages(['user' => 'Vous ne pouvez pas désactiver votre propre compte.']);
            }

            $isOwner = $user->hasRole(DefaultRole::Owner->value);
            $otherActiveOwners = User::role(DefaultRole::Owner->value)->where('is_active', true)->whereKeyNot($user->id)->count();
            if ($isOwner && $otherActiveOwners === 0) {
                throw ValidationException::withMessages(['user' => 'L\'entreprise doit garder au moins un propriétaire actif.']);
            }
        }

        $user->is_active = $active;
        $user->save();

        if (! $active) {
            $user->tokens()->delete();
            $user->setRememberToken(null);
            $user->save();
        }

        $this->audit->record($active ? 'user.activated' : 'user.deactivated', $user);

        return $user;
    }
}
