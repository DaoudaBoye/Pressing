<?php

declare(strict_types=1);

namespace App\Modules\Customers\Domain;

enum CustomerType: string
{
    case Individual = 'individual';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Particulier',
            self::Business => 'Entreprise',
        };
    }
}
