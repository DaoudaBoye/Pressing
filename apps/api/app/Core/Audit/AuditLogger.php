<?php

declare(strict_types=1);

namespace App\Core\Audit;

use App\Core\Tenancy\TenantContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Trace les opérations sensibles : qui, quoi, sur quoi, avant / après, depuis où.
 */
final readonly class AuditLogger
{
    public function __construct(
        private TenantContext $context,
        private Request $request,
    ) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(string $action, ?Model $subject = null, array $changes = [], ?int $tenantId = null): AuditLog
    {
        [$actorType, $actor] = $this->actor();

        $tenantId ??= $this->context->id();
        $write = fn () => AuditLog::query()->create([
            'tenant_id' => $tenantId,
            'actor_type' => $actorType,
            'actor_id' => $actor?->getAuthIdentifier(),
            'actor_name' => $actor?->name ?? null,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject ? (string) ($subject->getAttribute('public_id') ?? $subject->getKey()) : null,
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => $this->request->ip(),
            'user_agent' => substr((string) $this->request->userAgent(), 0, 255) ?: null,
        ]);

        // Événements de la plateforme (sans entreprise) ou d'une autre entreprise que le contexte :
        // écriture explicite hors du filtre tenant.
        return ($tenantId === null || $tenantId !== $this->context->id())
            ? $this->context->bypass($write)
            : $write();
    }

    /**
     * Différences « avant / après » d'un modèle modifié, sans les champs secrets.
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public static function diff(Model $model): array
    {
        $hidden = ['password', 'remember_token', 'updated_at'];
        $changes = [];
        foreach ($model->getChanges() as $key => $value) {
            if (! in_array($key, $hidden, true)) {
                $changes[$key] = ['from' => $model->getPrevious()[$key] ?? null, 'to' => $value];
            }
        }

        return $changes;
    }

    /** @return array{0: string, 1: ?Authenticatable} */
    private function actor(): array
    {
        if ($user = Auth::guard('platform')->user()) {
            return ['platform_user', $user];
        }

        if ($user = Auth::guard('web')->user()) {
            return ['user', $user];
        }

        return ['system', null];
    }
}
