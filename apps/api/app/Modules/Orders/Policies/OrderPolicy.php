<?php

declare(strict_types=1);

namespace App\Modules\Orders\Policies;

use App\Modules\Orders\Models\Order;
use App\Modules\Organization\Models\Agency;
use App\Modules\Staff\Domain\Permission;
use App\Modules\Staff\Models\User;

/**
 * Commandes : consultation limitée aux agences de l'employé (sauf accès à toutes les agences).
 */
final class OrderPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::OrdersView) || $actor->hasPermission(Permission::OrdersCreate);
    }

    public function view(User $actor, Order $order): bool
    {
        return $this->viewAny($actor) && $this->worksAt($actor, $order->agency_id);
    }

    /** Réception d'une commande ; l'agence choisie doit être une des siennes. */
    public function create(User $actor, ?Agency $agency = null): bool
    {
        return $actor->hasPermission(Permission::OrdersCreate)
            && ($agency === null || $this->worksAt($actor, $agency->id));
    }

    public function discount(User $actor): bool
    {
        return $actor->hasPermission(Permission::OrdersDiscount);
    }

    public function cancel(User $actor, Order $order): bool
    {
        return $actor->hasPermission(Permission::OrdersCancel) && $this->worksAt($actor, $order->agency_id);
    }

    private function worksAt(User $actor, int $agencyId): bool
    {
        return $actor->seesAllAgencies() || in_array($agencyId, $actor->agencyIds(), true);
    }
}
