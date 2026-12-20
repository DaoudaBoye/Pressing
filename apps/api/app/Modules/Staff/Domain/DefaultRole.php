<?php

declare(strict_types=1);

namespace App\Modules\Staff\Domain;

use App\Modules\Staff\Domain\Permission as P;

/**
 * Rôles créés pour chaque nouvelle entreprise. L'entreprise peut ensuite les ajuster
 * (sauf Propriétaire) et créer ses propres rôles.
 */
enum DefaultRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case AgencyManager = 'agency_manager';
    case Cashier = 'cashier';
    case ProductionAgent = 'production_agent';
    case QualityController = 'quality_controller';
    case Driver = 'driver';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Manager => 'Gérant',
            self::AgencyManager => 'Responsable d\'agence',
            self::Cashier => 'Réceptionniste-caissier',
            self::ProductionAgent => 'Agent de production',
            self::QualityController => 'Contrôleur qualité',
            self::Driver => 'Livreur',
            self::Accountant => 'Comptable',
        };
    }

    /** Le rôle Propriétaire a toujours toutes les permissions et ne peut pas être modifié. */
    public function isLocked(): bool
    {
        return $this === self::Owner;
    }

    /** @return list<P> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => P::cases(),
            self::Manager => array_values(array_filter(P::cases(), fn (P $p) => $p !== P::SubscriptionManage)),
            self::AgencyManager => [
                P::UsersView, P::UsersManage, P::CatalogView, P::CatalogManage,
                P::CustomersView, P::CustomersManage, P::OrdersView, P::OrdersCreate, P::OrdersUpdate,
                P::OrdersCancel, P::OrdersDiscount, P::OrdersReleaseUnpaid, P::ProductionAdvance,
                P::QualityCheck, P::IncidentsReport, P::PaymentsCollect, P::PaymentsVoid, P::CashOperate,
                P::CashValidate, P::ExpensesCreate, P::ExpensesApprove, P::ReportsFinancial,
                P::DeliveriesPlan, P::DeliveriesPerform, P::InventoryManage,
            ],
            self::Cashier => [
                P::CatalogView, P::CustomersView, P::CustomersManage, P::OrdersView, P::OrdersCreate,
                P::OrdersUpdate, P::OrdersDiscount, P::IncidentsReport, P::PaymentsCollect, P::CashOperate,
                P::ExpensesCreate, P::DeliveriesPlan,
            ],
            self::ProductionAgent => [P::OrdersView, P::ProductionAdvance, P::IncidentsReport],
            self::QualityController => [P::OrdersView, P::ProductionAdvance, P::QualityCheck, P::IncidentsReport],
            self::Driver => [P::CustomersView, P::OrdersView, P::IncidentsReport, P::PaymentsCollect, P::DeliveriesPerform],
            self::Accountant => [
                P::AllAgencies, P::UsersView, P::AuditView, P::CatalogView, P::CustomersView, P::OrdersView,
                P::ExpensesCreate, P::ReportsFinancial,
            ],
        };
    }
}
