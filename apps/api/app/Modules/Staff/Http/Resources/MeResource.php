<?php

declare(strict_types=1);

namespace App\Modules\Staff\Http\Resources;

use App\Core\Tenancy\Tenant;
use App\Modules\Organization\Http\Resources\CompanyResource;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil de l'employé connecté, avec ce dont l'interface a besoin pour s'adapter à son rôle.
 * Les permissions renvoyées servent au confort d'affichage : l'API les revérifie à chaque appel.
 *
 * @property User $resource
 */
final class MeResource extends JsonResource
{
    public static $wrap = null;

    public function __construct(User $user, private readonly Tenant $tenant)
    {
        parent::__construct($user);
    }

    public function toArray(Request $request): array
    {
        $user = $this->resource;

        return [
            'user' => [
                'id' => $user->public_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'company' => new CompanyResource($this->tenant),
            'roles' => $user->roles->map(fn ($role) => ['name' => $role->name, 'label' => $role->label ?? $role->name])->values()->all(),
            /** @var list<string> */
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
            'agencies' => Agency::query()->visibleTo($user)->where('is_active', true)->orderBy('name')->get()
                ->map(fn (Agency $a) => ['id' => $a->public_id, 'code' => $a->code, 'name' => $a->name])->values()->all(),
        ];
    }
}
