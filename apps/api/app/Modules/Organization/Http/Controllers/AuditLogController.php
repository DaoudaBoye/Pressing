<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Controllers;

use App\Core\Audit\AuditLog;
use App\Modules\Organization\Http\Resources\AuditLogResource;
use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class AuditLogController
{
    /**
     * Journal d'audit de l'entreprise, du plus récent au plus ancien.
     *
     * Filtres : action (préfixe, ex. « user. »), subject_type, subject_id.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $actor */
        $actor = $request->user();
        if (! $actor->hasPermission(Permission::AuditView)) {
            throw new AccessDeniedHttpException;
        }

        $logs = AuditLog::query()
            ->when($request->string('action')->toString(), fn (Builder $q, string $action) => $q->where('action', 'like', str_replace('%', '', $action).'%'))
            ->when($request->string('subject_type')->toString(), fn (Builder $q, string $type) => $q->where('subject_type', $type))
            ->when($request->string('subject_id')->toString(), fn (Builder $q, string $id) => $q->where('subject_id', $id))
            ->orderByDesc('id')
            ->cursorPaginate(min($request->integer('per_page', 50), 100));

        return AuditLogResource::collection($logs);
    }
}
