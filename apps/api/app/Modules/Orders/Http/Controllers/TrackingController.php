<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Controllers;

use App\Core\Tenancy\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Modules\Orders\Http\Resources\TrackingResource;
use App\Modules\Orders\Models\Order;

/**
 * Page de suivi publique, ouverte depuis le QR code du ticket client.
 * Le jeton aléatoire (40 caractères) fait office de clé : aucune autre donnée n'est acceptée.
 */
final class TrackingController
{
    public function __construct(private TenantContext $context) {}

    public function show(string $token): TrackingResource
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1, 404);

        $order = $this->context->bypass(function () use ($token) {
            $order = Order::query()->with(['agency', 'items'])->where('tracking_token', $token)->firstOrFail();
            $order->setAttribute('tenant_name', Tenant::query()->whereKey($order->tenant_id)->value('name'));

            return $order;
        });

        return new TrackingResource($order);
    }
}
