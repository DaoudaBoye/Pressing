<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

enum TenantStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case ReadOnly = 'read_only';
    case Suspended = 'suspended';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Essai gratuit',
            self::Active => 'Actif',
            self::PastDue => 'Paiement en retard',
            self::ReadOnly => 'Lecture seule',
            self::Suspended => 'Suspendu',
            self::Closed => 'Fermé',
        };
    }

    /** Les employés peuvent se connecter. */
    public function allowsAccess(): bool
    {
        return ! in_array($this, [self::Suspended, self::Closed], true);
    }

    /** Les employés peuvent modifier des données. */
    public function allowsWrites(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue], true);
    }
}
