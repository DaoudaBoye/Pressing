<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Controllers;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\TenantContext;
use App\Modules\Staff\Actions\AuthenticateStaff;
use App\Modules\Staff\Http\Requests\ChangePasswordRequest;
use App\Modules\Staff\Http\Requests\LoginRequest;
use App\Modules\Staff\Http\Resources\MeResource;
use App\Modules\Staff\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

final class AuthController
{
    /**
     * Connexion d'un employé (cookie de session Sanctum).
     *
     * Appeler d'abord GET /sanctum/csrf-cookie.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request, AuthenticateStaff $authenticate): Response
    {
        $authenticate($request, $request->string('identifier')->toString(), $request->string('password')->toString(), $request->boolean('remember'));

        return response()->noContent();
    }

    /** Déconnexion. */
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** Profil, entreprise, agences et permissions de l'employé connecté. */
    public function me(Request $request, TenantContext $context): MeResource
    {
        /** @var User $user */
        $user = $request->user();

        return new MeResource($user->load('roles'), $context->require());
    }

    /** Changer son mot de passe. */
    public function changePassword(ChangePasswordRequest $request, AuditLogger $audit): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['password' => $request->string('password')->toString()])->save();
        $audit->record('auth.password_changed', $user);

        return response()->noContent();
    }
}
