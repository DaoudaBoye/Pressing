<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Auth;

use App\Core\Tenancy\TenantContext;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Retrouve l'utilisateur authentifié avant que son tenant ne soit connu :
 * la recherche par identifiant se fait en contournement explicite et limité.
 * Le contexte tenant est ensuite posé par le middleware ResolveTenant.
 */
final class TenantAwareUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        return $this->context()->bypass(fn () => parent::retrieveById($identifier));
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        return $this->context()->bypass(fn () => parent::retrieveByToken($identifier, $token));
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        return $this->context()->bypass(fn () => parent::retrieveByCredentials($credentials));
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        $this->context()->bypass(fn () => parent::updateRememberToken($user, $token));
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        $this->context()->bypass(fn () => parent::rehashPasswordIfRequired($user, $credentials, $force));
    }

    private function context(): TenantContext
    {
        return app(TenantContext::class);
    }
}
