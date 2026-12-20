<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Core\Audit\AuditLogger;
use App\Modules\Platform\Http\Resources\PlatformUserResource;
use App\Modules\Platform\Models\PlatformUser;
use App\Modules\Staff\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PlatformAuthController
{
    /**
     * Connexion à la console SaaS.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request, AuditLogger $audit): Response
    {
        $email = Str::lower(trim($request->string('identifier')->toString()));
        $key = 'platform|'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'identifier' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ])->status(429);
        }

        $guard = Auth::guard('platform');
        if (! $guard->attempt(['email' => $email, 'password' => $request->string('password')->toString(), 'is_active' => true])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['identifier' => 'Identifiant ou mot de passe incorrect.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        /** @var PlatformUser $user */
        $user = $guard->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->record('platform.login', $user);

        return response()->noContent();
    }

    /** Déconnexion de la console SaaS. */
    public function logout(Request $request): Response
    {
        Auth::guard('platform')->logout();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** Administrateur connecté. */
    public function me(Request $request): PlatformUserResource
    {
        return new PlatformUserResource($request->user('platform'));
    }
}
