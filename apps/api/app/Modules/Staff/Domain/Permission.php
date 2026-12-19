<?php

declare(strict_types=1);

namespace App\Modules\Staff\Domain;

/**
 * Catalogue des permissions de l'espace pressing. Les rôles sont des regroupements de ces permissions.
 * Les permissions des modules à venir sont déclarées dès maintenant pour stabiliser les rôles.
 */
enum Permission: string
{
    // Accès à toutes les agences (sinon : seulement les agences affectées)
    case AllAgencies = 'scope.all_agencies';

    // Entreprise et organisation
    case CompanyManage = 'company.manage';
    case SubscriptionManage = 'subscription.manage';
    case AgenciesManage = 'agencies.manage';
    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';
    case AuditView = 'audit.view';

    // Catalogue et clients
    case CatalogView = 'catalog.view';
    case CatalogManage = 'catalog.manage';
    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';

    // Commandes et production
    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersUpdate = 'orders.update';
    case OrdersCancel = 'orders.cancel';
    case OrdersDiscount = 'orders.discount';
    case OrdersReleaseUnpaid = 'orders.release_unpaid';
    case ProductionAdvance = 'production.advance';
    case QualityCheck = 'quality.check';
    case IncidentsReport = 'incidents.report';

    // Finances
    case PaymentsCollect = 'payments.collect';
    case PaymentsVoid = 'payments.void';
    case CashOperate = 'cash.operate';
    case CashValidate = 'cash.validate';
    case ExpensesCreate = 'expenses.create';
    case ExpensesApprove = 'expenses.approve';
    case ReportsFinancial = 'reports.financial';

    // Logistique
    case DeliveriesPlan = 'deliveries.plan';
    case DeliveriesPerform = 'deliveries.perform';
    case InventoryManage = 'inventory.manage';

    public function label(): string
    {
        return match ($this) {
            self::AllAgencies => 'Accéder à toutes les agences',
            self::CompanyManage => 'Gérer les paramètres de l\'entreprise',
            self::SubscriptionManage => 'Gérer l\'abonnement',
            self::AgenciesManage => 'Gérer les agences',
            self::UsersView => 'Voir le personnel',
            self::UsersManage => 'Gérer le personnel',
            self::RolesManage => 'Gérer les rôles',
            self::AuditView => 'Consulter le journal d\'audit',
            self::CatalogView => 'Voir le catalogue et les tarifs',
            self::CatalogManage => 'Gérer le catalogue et les tarifs',
            self::CustomersView => 'Voir les clients',
            self::CustomersManage => 'Créer et modifier les clients',
            self::OrdersView => 'Voir les commandes',
            self::OrdersCreate => 'Réceptionner des commandes',
            self::OrdersUpdate => 'Modifier les commandes avant production',
            self::OrdersCancel => 'Annuler des commandes',
            self::OrdersDiscount => 'Accorder des remises',
            self::OrdersReleaseUnpaid => 'Remettre des articles non soldés',
            self::ProductionAdvance => 'Faire avancer la production',
            self::QualityCheck => 'Effectuer le contrôle qualité',
            self::IncidentsReport => 'Déclarer un incident',
            self::PaymentsCollect => 'Encaisser',
            self::PaymentsVoid => 'Annuler un paiement, rembourser',
            self::CashOperate => 'Ouvrir et clôturer la caisse',
            self::CashValidate => 'Valider les clôtures de caisse',
            self::ExpensesCreate => 'Saisir des dépenses',
            self::ExpensesApprove => 'Approuver des dépenses',
            self::ReportsFinancial => 'Consulter les rapports financiers',
            self::DeliveriesPlan => 'Planifier les livraisons',
            self::DeliveriesPerform => 'Effectuer les livraisons',
            self::InventoryManage => 'Gérer les stocks et fournisseurs',
        };
    }

    public function group(): string
    {
        return match (true) {
            str_starts_with($this->value, 'scope.'),
            str_starts_with($this->value, 'company.'),
            str_starts_with($this->value, 'subscription.'),
            str_starts_with($this->value, 'agencies.'),
            str_starts_with($this->value, 'users.'),
            str_starts_with($this->value, 'roles.'),
            str_starts_with($this->value, 'audit.') => 'Organisation',
            str_starts_with($this->value, 'catalog.'),
            str_starts_with($this->value, 'customers.') => 'Clients et catalogue',
            str_starts_with($this->value, 'orders.'),
            str_starts_with($this->value, 'production.'),
            str_starts_with($this->value, 'quality.'),
            str_starts_with($this->value, 'incidents.') => 'Commandes et production',
            str_starts_with($this->value, 'deliveries.'),
            str_starts_with($this->value, 'inventory.') => 'Logistique',
            default => 'Finances',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
