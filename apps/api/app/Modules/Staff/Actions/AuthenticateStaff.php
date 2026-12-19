<?php

declare(strict_types=1);

namespace App\Modules\Staff\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Support\PhoneNumber;
use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Modules\Staff\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Connexion d'un employé par e-mail ou téléphone, avec limitation des tentatives.
 */
final readonly class AuthenticateStaff
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private TenantContext $context,
        private AuditLogger $audit,
    ) {}

    public function __invoke(Request $request, string $identifier, string $password, bool $remember = false): User
    {
        $throttleKey = Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'identifier' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($throttleKey).' secondes.',
            ])->status(429);
        }

        $credentials = PhoneNumber::isEmail($identifier)
            ? ['email' => Str::lower(trim($identifier))]
            : ['phone' => PhoneNumber::normalize($identifier) ?? $identifier];

        $guard = Auth::guard('web');
        if (! $guard->attempt([...$credentials, 'password' => $password, 'is_active' => true], $remember)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages(['identifier' => 'Identifiant ou mot de passe incorrect.']);
        }

        /** @var User $user */
        $user = $guard->user();
        $tenant = Tenant::query()->findOrFail($user->tenant_id);

        if (! $tenant->status->allowsAccess()) {
            $guard->logout();
            $request->session()->forget('password_hash_web');
            throw ValidationException::withMessages(['identifier' => 'Le compte de votre entreprise est suspendu. Contactez le support.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $this->context->runAs($tenant, function () use ($user) {
            $user->forceFill(['last_login_at' => now()])->save();
            $this->audit->record('auth.login', $user);
        });

        return $user;
    }
}
